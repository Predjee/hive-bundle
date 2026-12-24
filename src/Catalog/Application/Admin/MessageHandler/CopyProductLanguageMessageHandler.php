<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Admin\Message\CopyProductLanguageMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductLanguages;
use Yiggle\Hive\Catalog\Domain\Event\ProductChangedEvent;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class CopyProductLanguageMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private ProductRepositoryInterface $products,
        private ProductLanguages $languages,
        private ContentLocalesInterface $locales,
    ) {
    }

    public function __invoke(CopyProductLanguageMessage $message): Product
    {
        $product = $this->products->get($message->productId) ?? throw CatalogItemNotFound::of('product', $message->productId);
        $locales = $this->locales->all();
        if ($message->from === $message->to || ! \in_array($message->from, $locales, true) || ! \in_array($message->to, $locales, true)) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.unknown_language');
        }
        $this->languages->copy($product, $message->from, $message->to, $message->overwrite);
        $this->events->dispatch(new ProductChangedEvent($product->getId(), $message->to));

        return $product;
    }
}

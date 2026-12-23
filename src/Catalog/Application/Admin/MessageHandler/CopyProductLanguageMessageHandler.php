<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivities;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivity;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Admin\Message\CopyProductLanguageMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductLanguages;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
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
        private ProductRepositoryInterface $products,
        private ProductLanguages $languages,
        private ContentLocalesInterface $locales,
        private WebsitePublicationInterface $website,
        private CatalogActivities $activities,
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
        $this->website->productChanged($product);
        $this->activities->product(CatalogActivity::MODIFIED, $product, $message->to);

        return $product;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Activity\CatalogTrashInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveProductMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductTitle;
use Yiggle\Hive\Catalog\Domain\Event\ProductRemovedEvent;
use Yiggle\Hive\Catalog\Domain\Repository\CompletenessRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * Its variants, values and article numbers go with it.
 *
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class RemoveProductMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private ProductTitle $titles,
        private ProductRepositoryInterface $products,
        private CatalogTrashInterface $trash,
        private CompletenessRepositoryInterface $completeness,
    ) {
    }

    public function __invoke(RemoveProductMessage $message): void
    {
        $product = $this->products->get($message->id) ?? throw CatalogItemNotFound::of('product', $message->id);
        $title = $this->titles->of($product);
        $this->trash->product($product, $title);
        $this->completeness->removeOf($product);
        $this->products->remove($product);
        $this->events->dispatch(new ProductRemovedEvent($message->id, $title));
    }
}

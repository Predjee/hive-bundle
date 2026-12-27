<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\CopyProductMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductCopies;
use Yiggle\Hive\Catalog\Domain\Event\ProductCreatedEvent;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class CopyProductMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private ProductRepositoryInterface $products,
        private ProductCopies $copies,
    ) {
    }

    public function __invoke(CopyProductMessage $message): Product
    {
        $original = $this->products->get($message->productId) ?? throw CatalogItemNotFound::of('product', $message->productId);
        $copy = $this->copies->copy($original, $message->sku, $message->withVariants);
        $this->events->dispatch(new ProductCreatedEvent($copy->getId(), $message->locale));

        return $copy;
    }
}

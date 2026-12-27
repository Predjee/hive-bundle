<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\ProductFormRecords;
use Yiggle\Hive\Catalog\Application\Product\ProductWriter;
use Yiggle\Hive\Catalog\Domain\Event\ProductChangedEvent;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class ModifyProductMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private ProductRepositoryInterface $products,
        private ProductWriter $writer,
        private ProductFormRecords $records,
    ) {
    }

    public function __invoke(ModifyProductMessage $message): Product
    {
        $product = $this->products->get($message->id) ?? throw CatalogItemNotFound::of('product', $message->id);
        $this->writer->apply($product, $message->change);
        $this->records->save($product, $message->change, $message->form);
        $this->events->dispatch(new ProductChangedEvent($product->getId(), $message->change->locale));
        return $product;
    }
}

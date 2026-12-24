<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductSearchTexts;
use Yiggle\Hive\Catalog\Application\Product\ProductWriter;
use Yiggle\Hive\Catalog\Application\Stock\ProductStock;
use Yiggle\Hive\Catalog\Domain\Event\ProductCreatedEvent;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class CreateProductMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private ProductRepositoryInterface $products,
        private ProductTypeRepositoryInterface $productTypes,
        private ProductWriter $writer,
        private ProductStock $stock,
        private ProductSearchTexts $searchTexts,
    ) {
    }

    public function __invoke(CreateProductMessage $message): Product
    {
        $productType = $this->productTypes->get($message->productTypeId) ?? throw CatalogItemNotFound::of('product type', $message->productTypeId);
        $product = $this->writer->create($productType, $message->change);
        $this->products->add($product);
        $this->stock->apply($product, $message->change);
        $this->searchTexts->apply($product, $message->change);

        $this->events->dispatch(new ProductCreatedEvent($product->getId(), $message->change->locale));
        return $product;
    }
}

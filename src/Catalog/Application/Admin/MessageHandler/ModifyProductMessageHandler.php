<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\ProductTabInterface;
use Yiggle\Hive\Catalog\Application\Product\ProductSearchTexts;
use Yiggle\Hive\Catalog\Application\Product\ProductWriter;
use Yiggle\Hive\Catalog\Application\Stock\ProductStock;
use Yiggle\Hive\Catalog\Domain\Event\ProductChangedEvent;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class ModifyProductMessageHandler
{
    /**
     * @param iterable<ProductTabInterface> $tabs
     */
    public function __construct(
        private EventDispatcherInterface $events,
        private ProductRepositoryInterface $products,
        private ProductWriter $writer,
        private ProductStock $stock,
        private ProductSearchTexts $searchTexts,
        #[AutowireIterator(ProductTabInterface::TAG)]
        private iterable $tabs = [],
    ) {
    }

    public function __invoke(ModifyProductMessage $message): Product
    {
        $product = $this->products->get($message->id) ?? throw CatalogItemNotFound::of('product', $message->id);
        $this->writer->apply($product, $message->change);
        $this->stock->apply($product, $message->change);
        $this->searchTexts->apply($product, $message->change);
        foreach ($this->tabs as $tab) {
            $tab->write($product->getId(), $message->form, $message->change->locale);
        }
        $this->events->dispatch(new ProductChangedEvent($product->getId(), $message->change->locale));
        return $product;
    }
}

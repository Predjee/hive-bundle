<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Stock;

use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Product\Message\ProductsChanged;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\Event\StockChangedEvent;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\NotEnoughStock;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\Stock;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Catalog\Domain\Repository\StockRepositoryInterface;

/**
 * Counts, adds and takes stock. Setting a count goes with the save that flushes it; adding and taking are written at
 * once, so the website's pages and index are told here.
 *
 * @internal
 */
final readonly class StockWriter
{
    public function __construct(
        private SellableItems $items,
        private StockRepositoryInterface $stock,
        private EventDispatcherInterface $events,
        private MessageBusInterface $bus,
        private WebsitePublicationInterface $website,
    ) {
    }

    /**
     * Null stops counting: the item is then always available.
     *
     * @throws CatalogRuleViolation
     */
    public function set(string $itemId, ?int $onHand): void
    {
        [$product, $variant] = $this->items->resolve($itemId);
        $this->count($product, $variant, $onHand);
    }

    /**
     * For an item of a product being saved, whose new variants are not stored yet.
     *
     * @throws CatalogRuleViolation
     */
    public function count(Product $product, ?Variant $variant, ?int $onHand): void
    {
        $itemId = $variant?->getId() ?? $product->getId();
        $stock = $this->stock->get($itemId);
        $previous = $stock?->getOnHand();
        if ($onHand === null) {
            $stock === null || $this->stock->remove($stock);
        } elseif ($stock === null) {
            $this->stock->add(Stock::count($product, $variant, $onHand));
        } else {
            $stock->recount($onHand);
        }
        if ($previous !== $onHand) {
            $this->events->dispatch(new StockChangedEvent($product->getId(), $itemId, $onHand, $previous));
        }
    }

    /**
     * A positive number adds units, a negative one takes them.
     *
     * @throws CatalogRuleViolation when the stock is not counted or would go below zero
     */
    public function adjust(string $itemId, int $delta): int
    {
        $this->items->resolve($itemId);
        try {
            $changed = $this->stock->adjust($itemId, $delta);
        } catch (NotEnoughStock) {
            throw CatalogRuleViolation::at('stock', 'yiggle_hive.catalog.error.stock_below_zero');
        }
        if ($changed === null) {
            throw CatalogRuleViolation::at('stock', 'yiggle_hive.catalog.error.stock_not_counted');
        }
        $this->changed($itemId, $changed);

        return $changed['onHand'];
    }

    /**
     * @param array{productId: string, previous: int, onHand: int} $changed
     */
    public function changed(string $itemId, array $changed): void
    {
        $this->events->dispatch(new StockChangedEvent($changed['productId'], $itemId, $changed['onHand'], $changed['previous']));
        $this->website->offerChanged($changed['productId']);
        $this->bus->dispatch(new ProductsChanged([$changed['productId']]));
    }
}

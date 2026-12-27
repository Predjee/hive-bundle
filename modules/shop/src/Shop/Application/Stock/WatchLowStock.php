<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Stock;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Catalog\Application\Stock\LowStockLevelsInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Shop\Domain\Event\StockRanLowEvent;
use Yiggle\Hive\Shop\Domain\LowItem;
use Yiggle\Hive\Submission\Domain\Event\SubmissionCompletedEvent;

/**
 * Compares what is left with what was there before the order, so the order that crosses the number tells, and the ones
 * after it do not.
 *
 * @internal
 */
final readonly class WatchLowStock
{
    public function __construct(
        private UnitsTaken $taken,
        private StockInterface $stock,
        private LowStockLevelsInterface $levels,
        private OrderRepositoryInterface $orders,
        private EventDispatcherInterface $events,
        private ProductDirectoryInterface $products,
    ) {
    }

    #[AsEventListener]
    public function completed(SubmissionCompletedEvent $event): void
    {
        $taken = $this->taken->by($event->submission->getUuid());
        $order = $taken === [] ? null : $this->orders->findBySubmission($event->submission);
        $low = $order === null ? [] : $this->low($order, $taken);
        if ($order !== null && $low !== []) {
            $this->events->dispatch(new StockRanLowEvent($order, $low));
        }
    }

    /**
     * @param array<string, int> $taken
     *
     * @return list<LowItem>
     */
    private function low(OrderInterface $order, array $taken): array
    {
        $itemIds = array_map(strval(...), array_keys($taken));
        $left = $this->stock->onHandOf($itemIds);
        $low = [];
        foreach ($this->levels->lowLevelsOf($itemIds) as $itemId => $level) {
            if (isset($left[$itemId]) && $left[$itemId] <= $level && $level < $left[$itemId] + $taken[$itemId]) {
                $low[] = new LowItem($itemId, $this->nameOn($order, $itemId), $left[$itemId]);
            }
        }

        return $low;
    }

    private function nameOn(OrderInterface $order, string $itemId): string
    {
        $reference = ShopAvailability::reference($itemId)->value;
        foreach ($order->getLines() as $line) {
            if ($line->getItemReference() === $reference) {
                return Joined::with(' ', [$line->getLabel(), $line->getDescription()]);
            }
        }

        // Sold in a set, so not on the order by its name.
        return $this->products->skusOf([$itemId])[$itemId] ?? $itemId;
    }
}

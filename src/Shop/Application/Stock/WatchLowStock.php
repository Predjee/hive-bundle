<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Stock;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Domain\Repository\StockRepositoryInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Event\StockRanLowEvent;
use Yiggle\Hive\Shop\Domain\LowItem;
use Yiggle\Hive\Submission\Domain\Event\SubmissionCompletedEvent;
use Yiggle\Hive\Submission\Domain\Model\ReservationState;
use Yiggle\Hive\Submission\Domain\Repository\ReservationRepositoryInterface;

/**
 * Compares what is left with what was there before the order, so the order that crosses the number tells, and the ones
 * after it do not.
 *
 * @internal
 */
final readonly class WatchLowStock
{
    public function __construct(
        private ReservationRepositoryInterface $reservations,
        private StockInterface $stock,
        private StockRepositoryInterface $levels,
        private OrderRepositoryInterface $orders,
        private EventDispatcherInterface $events,
    ) {
    }

    #[AsEventListener]
    public function completed(SubmissionCompletedEvent $event): void
    {
        $taken = $this->takenBy($event->submission->getUuid());
        $order = $taken === [] ? null : $this->orders->findBySubmission($event->submission);
        $low = $order === null ? [] : $this->low($order, $taken);
        if ($order !== null && $low !== []) {
            $this->events->dispatch(new StockRanLowEvent($order, $low));
        }
    }

    /**
     * @return array<string, int> units by item id
     */
    private function takenBy(string $submissionUuid): array
    {
        $taken = [];
        foreach ($this->reservations->forSubmission($submissionUuid) as $reservation) {
            $itemId = ShopAvailability::itemId($reservation->getItem());
            if ($itemId !== null && $reservation->getState() === ReservationState::Confirmed) {
                $taken[$itemId] = $reservation->getQuantity() - $reservation->getOverLimit();
            }
        }

        return $taken;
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
                $low[] = new LowItem($itemId, self::nameOn($order, $itemId), $left[$itemId]);
            }
        }

        return $low;
    }

    private static function nameOn(OrderInterface $order, string $itemId): string
    {
        $reference = ShopAvailability::reference($itemId)->value;
        foreach ($order->getLines() as $line) {
            if ($line->getItemReference() === $reference) {
                return implode(' ', array_filter([$line->getLabel(), $line->getDescription()]));
            }
        }

        return $itemId;
    }
}

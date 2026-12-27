<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Round;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Picking\Application\Items\ItemsInterface;
use Yiggle\Hive\Picking\Application\Orders\AllOrders;
use Yiggle\Hive\Picking\Application\Orders\GoodsToPick;
use Yiggle\Hive\Picking\Application\Orders\OrderToPick;
use Yiggle\Hive\Picking\Application\Shelf\ShelfPlacesInterface;
use Yiggle\Hive\Picking\Domain\Model\PickOrder;
use Yiggle\Hive\Picking\Domain\Model\PickRound;
use Yiggle\Hive\Picking\Domain\PickedProduct;
use Yiggle\Hive\Picking\Domain\PickingRefused;
use Yiggle\Hive\Picking\Domain\Repository\PickRoundRepositoryInterface;

/**
 * Puts what waits in boxes. A set is picked by its parts, unless it has a place on a shelf itself: then somebody packed it beforehand.
 *
 * @internal
 */
final readonly class StartRound
{
    public function __construct(
        private AllOrders $orders,
        private PickRoundRepositoryInterface $rounds,
        private ShelfPlacesInterface $places,
        private ItemsInterface $items,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param list<string> $orderIds
     *
     * @throws PickingRefused
     */
    public function with(array $orderIds, ?int $pickerId): PickRound
    {
        $waiting = $this->orders->ofOrders($orderIds);
        if ($waiting === []) {
            throw PickingRefused::nothingToPick();
        }
        $all = array_merge(...array_values(array_map(static fn (OrderToPick $order): array => $order->goods, $waiting)));
        $known = $this->items->withNumbers(array_values(array_unique(array_filter(array_map(static fn (GoodsToPick $goods): ?string => $goods->clues->itemId === null ? $goods->clues->articleNumber : null, $all)))));
        $itemOf = static fn (GoodsToPick $goods): ?string => $goods->clues->itemId ?? $known[$goods->clues->articleNumber ?? ''] ?? null;
        $sets = $this->setsIn(array_values(array_unique(array_filter(array_map($itemOf, $all)))));
        $round = new PickRound($pickerId, $this->clock->now());
        // Box 1 is the oldest, whichever shop it is from.
        uasort($waiting, static fn (OrderToPick $a, OrderToPick $b): int => $a->placedAt <=> $b->placedAt);
        foreach ($waiting as $order) {
            $box = $round->add($order->id, $order->reference);
            foreach ($order->goods as $goods) {
                $this->put($box, $goods, $itemOf($goods), $sets[$itemOf($goods) ?? ''] ?? [], $order->locale);
            }
        }
        $this->rounds->add($round);

        return $round;
    }

    /**
     * @param array<string, int> $parts
     */
    private function put(PickOrder $box, GoodsToPick $goods, ?string $itemId, array $parts, string $locale): void
    {
        if ($parts === []) {
            $box->add($goods->lineId, new PickedProduct($itemId, $goods->label, $goods->clues->articleNumber, $goods->clues->barcode, $goods->clues->picture, $goods->clues->place), $goods->units, 1, $goods->customerText);

            return;
        }
        $items = $this->items->of(array_map(strval(...), array_keys($parts)), $locale);
        foreach ($parts as $partId => $perUnit) {
            $item = $items[$partId] ?? null;
            $box->add($goods->lineId, new PickedProduct((string) $partId, $item->label ?? $goods->label, $item?->articleNumber), $goods->units * $perUnit, $perUnit, $goods->customerText);
        }
    }

    /**
     * @param list<string> $itemIds
     *
     * @return array<string, array<string, int>> the units of each part, by set
     */
    private function setsIn(array $itemIds): array
    {
        $sets = $itemIds === [] ? [] : $this->items->partsOf($itemIds);

        return array_diff_key($sets, $this->places->of(array_map(strval(...), array_keys($sets))));
    }
}

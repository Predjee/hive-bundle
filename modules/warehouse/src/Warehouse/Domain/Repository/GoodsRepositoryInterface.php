<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Domain\Repository;

use Yiggle\Hive\Warehouse\Domain\Model\GoodsMove;
use Yiggle\Hive\Warehouse\Domain\Model\Place;
use Yiggle\Hive\Warehouse\Domain\Model\PlacedGoods;

/**
 * @internal
 */
interface GoodsRepositoryInterface
{
    public function unitsAt(Place $place, string $itemId): int;

    /**
     * Holds the places while it runs, so two people at one shelf wait for each other. What it changes and logs, here and in
     * the stock, is stored together or not at all.
     *
     * @template T
     *
     * @param list<Place>   $places
     * @param \Closure(): T $do
     *
     * @return T
     */
    public function exclusively(array $places, \Closure $do): mixed;

    /**
     * Only for a place that is held.
     *
     * @return bool false when there are not that many
     */
    public function change(Place $place, string $itemId, int $units): bool;

    /**
     * Only for a place that is held.
     *
     * @return int how many were taken: what is wanted, or what there is when that is less
     */
    public function take(Place $place, string $itemId, int $most): int;

    /**
     * @param list<string> $placeIds
     *
     * @return list<PlacedGoods>
     */
    public function on(array $placeIds): array;

    /**
     * @param list<string> $itemIds
     *
     * @return list<PlacedGoods> where to take from first: places for picking before the reserve, each in the order of the shelves
     */
    public function of(array $itemIds): array;

    public function log(GoodsMove $move): void;

    /**
     * @return list<GoodsMove> the last one first
     */
    public function movesOf(string $itemId, int $limit): array;

    /**
     * @return list<GoodsMove> what was sent for it and did not come back
     */
    public function sentFor(string $orderId): array;
}

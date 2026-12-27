<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Application\Goods;

/**
 * Units that are sold and still on the shelf. They are out of the stock and in the warehouse.
 *
 * @internal
 */
interface WaitingUnitsInterface
{
    /**
     * @param list<string> $itemIds
     *
     * @return array<string, int> by item
     */
    public function of(array $itemIds): array;
}

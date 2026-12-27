<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Stock;

/**
 * From how many units left an item runs low. It is apart from the count, so it also works when the count comes from
 * another system; replace it when that system has numbers of its own.
 *
 * @api
 */
interface LowStockLevelsInterface
{
    /**
     * @param list<string> $itemIds
     *
     * @return array<string, int> by item id; an item nobody set a number for is left out
     */
    public function lowLevelsOf(array $itemIds): array;
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Repository;

use Yiggle\Hive\Catalog\Domain\Model\Product;

/**
 * @internal
 */
interface SetPartRepositoryInterface
{
    /**
     * @param list<string> $itemIds
     *
     * @return array<string, array<string, int>> the units of each part by its id, by set; an item that is no set is left out
     */
    public function ofSets(array $itemIds): array;

    /**
     * @param list<string> $partIds
     *
     * @return array<string, string> the product id of each set that holds one of them, by set
     */
    public function setsWith(array $partIds): array;

    /**
     * Written with the save that flushes it.
     *
     * @param array<string, int> $parts units by item id; empty for what is no set
     */
    public function replace(string $setId, Product $product, array $parts): void;
}

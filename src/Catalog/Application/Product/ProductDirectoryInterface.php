<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

/**
 * What another slice that keeps data beside products asks about their ids.
 *
 * @api
 */
interface ProductDirectoryInterface
{
    /**
     * The product an item belongs to: itself, or the product of a variant. Null when there is no such item.
     */
    public function productIdOf(string $itemId): ?string;

    /**
     * Those that were removed and cannot be restored any more, so what is kept beside them can go too.
     *
     * @param list<string> $productIds
     *
     * @return list<string>
     */
    public function goneForGood(array $productIds): array;
}

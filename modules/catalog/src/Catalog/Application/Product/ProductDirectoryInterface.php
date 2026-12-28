<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

/**
 * What another slice that keeps data beside products asks about their ids.
 *
 * @api
 *
 * @use-only
 */
interface ProductDirectoryInterface
{
    /**
     * The product an item belongs to: itself, or the product of a variant. Null when there is no such item.
     */
    public function productIdOf(string $itemId): ?string;

    /**
     * For many at once.
     *
     * @param list<string> $itemIds
     *
     * @return array<string, string> by item; what is not known is left out
     */
    public function productIdsOf(array $itemIds): array;

    /**
     * What another system knows the items by. It works inside your own `StockInterface` too, where reading a whole
     * product would ask for its stock again.
     *
     * @param list<string> $itemIds
     *
     * @return array<string, string> article number by item id; an item without one is left out
     */
    public function skusOf(array $itemIds): array;

    /**
     * Those that were removed and cannot be restored any more, so what is kept beside them can go too.
     *
     * @param list<string> $productIds
     *
     * @return list<string>
     */
    public function goneForGood(array $productIds): array;

    /**
     * What another system knows by its article number.
     *
     * @param list<string> $articleNumbers
     *
     * @return array<string, string> item id by article number, without those the catalogue does not have
     */
    public function itemsWith(array $articleNumbers): array;
}

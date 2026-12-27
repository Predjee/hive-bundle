<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Order;

/**
 * How products are named on order lines, to find who bought them.
 *
 * @api
 *
 * @use-only
 */
interface SoldItemsInterface
{
    /**
     * The admin field type that chooses products.
     */
    public const string SELECTION = 'hive_catalog_product_selection';

    /**
     * What the order lines of these products carry as item reference, those of all variants included.
     *
     * @param list<string> $productIds
     *
     * @return list<string>
     */
    public function referencesOf(array $productIds): array;
}

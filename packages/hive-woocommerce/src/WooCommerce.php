<?php

declare(strict_types=1);

namespace Yiggle\HiveWooCommerce;

/**
 * @internal
 */
final class WooCommerce
{
    /**
     * What editors read, and what Hive stores with orders, stock and prices.
     */
    public const string NAME = 'WooCommerce';

    /**
     * A custom field of an order that comes from Hive, so it is found again when an answer got lost.
     */
    public const string ORDER_FIELD = 'hive_order';

    /**
     * What Hive told last about who bought it and where it goes, so only a correction made in Hive overwrites what is there.
     */
    public const string ADDRESSES_FIELD = 'hive_addresses';

    private function __construct()
    {
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin;

/**
 * @internal
 */
final class ShopAdminKeys
{
    public const string RESOURCE_KEY_DELIVERY = 'hive_shop_delivery_methods';

    public const string RESOURCE_KEY_ORDERS = 'hive_shop_orders';

    public const string ORDERS_VIEW = 'yiggle_hive.shop.orders';

    public const string ORDERS_VIEW_TYPE = 'yiggle_hive.orders_workspace';

    public const string NAVIGATION_ORDERS = 'yiggle_hive.shop.orders.navigation';

    public const string DELIVERY_LIST_VIEW = 'yiggle_hive.shop.delivery';

    public const string NAVIGATION_DELIVERY = 'yiggle_hive.shop.delivery.navigation';

    private function __construct()
    {
    }
}

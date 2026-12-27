<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;

/**
 * *Shop*: how the shop sells, while *Sales* holds what was sold. Created by the first admin that has an item for it, so the admins keep the priorities that order their
 * permissions in the role editor.
 *
 * @api
 */
final class ShopNavigation
{
    /**
     * Between what was sold and the catalogue.
     */
    private const int POSITION = 37;

    private function __construct()
    {
    }

    public static function in(NavigationItemCollection $navigation): NavigationItem
    {
        if ($navigation->has(HiveAdminKeys::NAVIGATION_SHOP)) {
            return $navigation->get(HiveAdminKeys::NAVIGATION_SHOP);
        }

        $shop = new NavigationItem(HiveAdminKeys::NAVIGATION_SHOP);
        $shop->setIcon('fa-shopping-basket');
        $shop->setPosition(self::POSITION);
        $navigation->add($shop);

        return $shop;
    }

    /**
     * For what goes with the shop when there is one: a part without a shop has it under *Sales*. Ask it after the shop's own admin.
     */
    public static function orSales(NavigationItemCollection $navigation): NavigationItem
    {
        return $navigation->has(HiveAdminKeys::NAVIGATION_SHOP) ? self::in($navigation) : SalesNavigation::in($navigation);
    }
}

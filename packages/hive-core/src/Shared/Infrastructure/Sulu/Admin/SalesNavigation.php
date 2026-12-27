<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;

/**
 * *Sales*. Created by the first admin that has an item for it, so the admins keep the priorities that order their
 * permissions in the role editor.
 *
 * @api
 */
final class SalesNavigation
{
    /**
     * What comes in every day, so before the catalogue it is sold from.
     */
    private const int POSITION = 36;

    private function __construct()
    {
    }

    public static function in(NavigationItemCollection $navigation): NavigationItem
    {
        if ($navigation->has(HiveAdminKeys::NAVIGATION_SALES)) {
            return $navigation->get(HiveAdminKeys::NAVIGATION_SALES);
        }

        $sales = new NavigationItem(HiveAdminKeys::NAVIGATION_SALES);
        $sales->setIcon('su-euro');
        $sales->setPosition(self::POSITION);
        $navigation->add($sales);

        return $sales;
    }
}

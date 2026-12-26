<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;

/**
 * Created by the first money admin that has an item for it, so the admins keep the priorities that order their
 * permissions in the role editor.
 *
 * @internal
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
        if ($navigation->has(PaymentAdminKeys::NAVIGATION_SALES)) {
            return $navigation->get(PaymentAdminKeys::NAVIGATION_SALES);
        }

        $sales = new NavigationItem(PaymentAdminKeys::NAVIGATION_SALES);
        $sales->setIcon('su-euro');
        $sales->setPosition(self::POSITION);
        $navigation->add($sales);

        return $sales;
    }
}

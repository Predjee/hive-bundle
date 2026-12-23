<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\NavigationPositions;

/**
 * The *Catalogue* menu item the catalogue screens hang under; Sulu hides it while it has no screen.
 *
 * @internal
 */
final class CatalogNavigation
{
    private function __construct()
    {
    }

    public static function in(NavigationItemCollection $navigation): NavigationItem
    {
        if ($navigation->has(CatalogAdminKeys::NAVIGATION_CATALOG)) {
            return $navigation->get(CatalogAdminKeys::NAVIGATION_CATALOG);
        }

        $catalog = new NavigationItem(CatalogAdminKeys::NAVIGATION_CATALOG);
        $catalog->setIcon('su-tag');
        $catalog->setPosition(NavigationPositions::CATALOG);
        $navigation->add($catalog);

        return $catalog;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;

/**
 * The *Catalogue* menu item the catalogue screens hang under; Sulu hides it while it has no screen.
 *
 * @internal
 */
final class CatalogNavigation
{
    /**
     * After what is sold with it, before Sulu's contacts (40).
     */
    private const int POSITION = 37;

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
        $catalog->setPosition(self::POSITION);
        $navigation->add($catalog);

        return $catalog;
    }
}

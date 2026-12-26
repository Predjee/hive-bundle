<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;

/**
 * *Hive settings*: one menu for everything that sets Yiggle Hive up, apart from Sulu's own *Settings*. It runs before
 * the slices' admins, as Sulu's own admin does for *Settings*, so each slice adds its item under the key; Sulu leaves
 * the menu out while it has none.
 *
 * @internal
 */
final class HiveSettingsAdmin extends Admin
{
    /**
     * After the menus of daily work, before Sulu's own Settings.
     */
    private const int POSITION = 90;

    #[\Override]
    public static function getPriority(): int
    {
        return 9000;
    }

    #[\Override]
    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        $settings = new NavigationItem(HiveAdminKeys::NAVIGATION_SETTINGS);
        $settings->setIcon('su-cog');
        $settings->setPosition(self::POSITION);
        $navigationItemCollection->add($settings);
    }
}

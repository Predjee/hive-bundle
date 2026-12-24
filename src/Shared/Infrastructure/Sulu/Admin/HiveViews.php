<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpIntro;

/**
 * The screens Yiggle Hive registers that the editor works in: its own views, not the tab bars that hold them.
 *
 * @internal
 */
final class HiveViews
{
    private const array CONTAINERS = ['sulu_admin.resource_tabs', 'sulu_admin.tabs'];

    private function __construct()
    {
    }

    /**
     * @return array<string, ViewBuilderInterface> by view name
     */
    public static function in(ViewCollection $views): array
    {
        $screens = [];
        foreach ($views->all() as $builder) {
            $view = $builder->getView();
            if (HelpIntro::isHive($view->getName()) && ! \in_array($view->getType(), self::CONTAINERS, true)) {
                $screens[$view->getName()] = $builder;
            }
        }

        return $screens;
    }
}

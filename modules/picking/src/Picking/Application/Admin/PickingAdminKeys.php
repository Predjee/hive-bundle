<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Admin;

/**
 * @internal
 */
final class PickingAdminKeys
{
    public const string SECURITY_CONTEXT = 'yiggle.hive.picking';

    public const string LIST_VIEW = 'yiggle_hive.picking';

    public const string ROUND_VIEW = 'yiggle_hive.picking.round';

    public const string LIST_VIEW_TYPE = 'yiggle_hive.picking_list';

    public const string ROUND_VIEW_TYPE = 'yiggle_hive.picking_round';

    public const string NAVIGATION = 'yiggle_hive.picking.navigation';

    private function __construct()
    {
    }
}

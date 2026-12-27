<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application\Admin;

/**
 * @internal
 */
final class ReturnsAdminKeys
{
    public const string RESOURCE_KEY = 'hive_returns';

    public const string LIST_VIEW = 'yiggle_hive.returns';

    public const string NAVIGATION = 'yiggle_hive.returns.navigation';

    public const string RESOURCE_KEY_SETTINGS = 'hive_return_settings';

    public const string SETTINGS_VIEW = 'yiggle_hive.return_settings';

    public const string NAVIGATION_SETTINGS = 'yiggle_hive.returns.settings.navigation';

    /**
     * No service, so none is stored; Sulu does not show a choice without a name as chosen.
     */
    public const string LABEL_BY_CUSTOMER = 'by_customer';

    private function __construct()
    {
    }
}

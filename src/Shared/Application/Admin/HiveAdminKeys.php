<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin;

/**
 * Every context's admin uses these, whether or not its screen belongs to a form.
 *
 * @internal
 */
final class HiveAdminKeys
{
    /**
     * Sulu shows it untranslated in *Settings > User roles*.
     */
    public const string SECURITY_GROUP = 'Yiggle Hive';

    /**
     * The *Hive settings* menu, where each slice adds what sets it up.
     */
    public const string NAVIGATION_SETTINGS = 'yiggle_hive.navigation.settings';

    /**
     * Every view Yiggle Hive registers is named with it.
     */
    public const string VIEW_PREFIX = 'yiggle_hive.';

    public const string SETTINGS_DOCUMENT_VIEW_TYPE = 'yiggle_hive.settings_document';

    private function __construct()
    {
    }
}

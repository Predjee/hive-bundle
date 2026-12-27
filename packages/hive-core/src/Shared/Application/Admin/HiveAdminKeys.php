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

    public const string NAVIGATION_SALES = 'yiggle_hive.commerce.navigation.sales';

    public const string NAVIGATION_SHOP = 'yiggle_hive.navigation.shop';

    /**
     * Every view Yiggle Hive registers is named with it.
     */
    public const string VIEW_PREFIX = 'yiggle_hive.';

    /**
     * Sulu's Save as the save bar under a form Sulu renders, so it saves like every Hive document.
     */
    public const string SAVE_BAR_ACTION = 'yiggle_hive.save_bar';

    public const string SETTINGS_DOCUMENT_VIEW_TYPE = 'yiggle_hive.settings_document';

    /**
     * A short list whose rows open a record, see RecordList.
     */
    public const string RECORD_LIST_VIEW_TYPE = 'yiggle_hive.record_list';

    private function __construct()
    {
    }
}

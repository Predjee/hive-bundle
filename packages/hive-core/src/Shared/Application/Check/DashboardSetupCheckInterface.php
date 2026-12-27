<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Check;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * A setup check that Processing shows too: about something an editor only notices when no mail or invoice goes out,
 * and cheap enough to run every few minutes. Checks that only matter at deploy time stay on the console.
 *
 * @internal
 */
#[AutoconfigureTag(self::DASHBOARD_TAG)]
interface DashboardSetupCheckInterface extends SetupCheckInterface
{
    public const string DASHBOARD_TAG = 'yiggle_hive.dashboard_setup_check';
}

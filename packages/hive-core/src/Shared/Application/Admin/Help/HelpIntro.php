<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Help;

use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;

/**
 * What a Hive screen is for, in a sentence or two: the first thing its help panel says. Its text is an `admin`
 * translation key named after the view, so every screen has one without a provider.
 *
 * @internal
 */
final class HelpIntro
{
    private const string KEY = 'yiggle_hive.help.views.';

    private function __construct()
    {
    }

    /**
     * Whether Yiggle Hive registered the view.
     */
    public static function isHive(string $view): bool
    {
        return str_starts_with($view, HiveAdminKeys::VIEW_PREFIX) && \strlen($view) > \strlen(HiveAdminKeys::VIEW_PREFIX);
    }

    public static function keyOf(string $view): string
    {
        return self::KEY . str_replace('.', '_', substr($view, \strlen(HiveAdminKeys::VIEW_PREFIX)));
    }
}

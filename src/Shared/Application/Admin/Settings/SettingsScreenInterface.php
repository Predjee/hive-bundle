<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Settings;

/**
 * A source of admin screens, asked in turn until one serves the key.
 *
 * @internal
 */
interface SettingsScreenInterface
{
    public const string TAG = 'yiggle_hive.admin.settings_screen';

    /**
     * The same for every user, as Sulu caches the metadata built from it. Null for a screen it does not serve.
     */
    public function layout(string $screen): ?SettingsScreen;

    /**
     * Without what the current user may not see.
     *
     * @throws SettingsScreenDenied
     */
    public function visibleLayout(string $screen): ?SettingsScreen;
}

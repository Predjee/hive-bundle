<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Settings;

/**
 * A guarded section is disabled and hidden by the lists of SettingsConditions; its key names it there.
 *
 * @internal
 */
final readonly class SettingsScreenSection
{
    public function __construct(
        public string $key,
        public SettingsSectionBuilder $section,
        public bool $guarded = false,
    ) {
    }
}

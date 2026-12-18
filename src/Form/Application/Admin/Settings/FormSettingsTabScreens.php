<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Settings;

use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsScreen;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsScreenDenied;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsScreenInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsScreenSection;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * A tab without an available section is no screen, so another source may serve its key.
 *
 * @internal
 */
final readonly class FormSettingsTabScreens implements SettingsScreenInterface
{
    public function __construct(
        private FormSettingsSections $sections,
        private FormSettingsAccessInterface $access,
    ) {
    }

    #[\Override]
    public function layout(string $screen): ?SettingsScreen
    {
        $tab = FormSettingsTab::fromFormKey($screen);
        $sections = $tab === null ? [] : $this->sections->forTab($tab);
        if ($sections === []) {
            return null;
        }

        $items = [];
        foreach ($sections as $section) {
            $builder = new SettingsSectionBuilder(FormSettingsSections::sectionName($section));
            $section->build($builder);
            $items[] = new SettingsScreenSection($section::key(), $builder, guarded: true);
        }

        return new SettingsScreen($screen, $items);
    }

    #[\Override]
    public function visibleLayout(string $screen): ?SettingsScreen
    {
        if (FormSettingsTab::fromFormKey($screen) !== null && ! $this->access->canView(FormAdminPermissions::SECURITY_CONTEXT)) {
            throw SettingsScreenDenied::forScreen($screen);
        }

        return $this->layout($screen)?->without($this->sections->hidden());
    }
}

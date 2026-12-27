<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Settings;

use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;

/**
 * The sections and loose fields of one screen, under its Sulu form key. Sulu's metadata and the settings schema are
 * both read from it.
 *
 * @internal
 */
final readonly class SettingsScreen
{
    /**
     * @param list<SettingsField|SettingsScreenSection> $items
     */
    public function __construct(
        public string $key,
        public array $items,
    ) {
        $names = [];
        foreach ($items as $item) {
            $name = $item instanceof SettingsField ? $item->name() : $item->section->name();
            if (isset($names[$name])) {
                throw new \LogicException(\sprintf('Two items on the "%s" screen are named "%s"; a name must be unique per screen.', $key, $name));
            }
            $names[$name] = true;
        }
    }

    public static function ofForm(string $key, AdminFormBuilder $form): self
    {
        return new self($key, array_map(
            static fn (SettingsField|SettingsSectionBuilder $item): SettingsField|SettingsScreenSection => $item instanceof SettingsSectionBuilder ? new SettingsScreenSection($item->name(), $item) : $item,
            $form->items(),
        ));
    }

    /**
     * @param list<string> $sectionKeys
     */
    public function without(array $sectionKeys): self
    {
        return new self($this->key, array_values(array_filter(
            $this->items,
            static fn (SettingsField|SettingsScreenSection $item): bool => $item instanceof SettingsField || ! \in_array($item->key, $sectionKeys, true),
        )));
    }
}

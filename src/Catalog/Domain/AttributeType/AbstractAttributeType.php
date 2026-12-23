<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\AttributeType;

/**
 * One value, no settings, no choices, not an axis, not unique, not filterable or sortable.
 *
 * @api
 */
abstract class AbstractAttributeType implements AttributeTypeInterface
{
    #[\Override]
    public function multiple(AttributeSettings $settings): bool
    {
        return false;
    }

    #[\Override]
    public function usesChoices(): bool
    {
        return false;
    }

    #[\Override]
    public function normaliseSettings(array $input): AttributeSettings
    {
        return AttributeSettings::none();
    }

    #[\Override]
    public function fixedSettings(): array
    {
        return [];
    }

    #[\Override]
    public function canBeAxis(): bool
    {
        return false;
    }

    #[\Override]
    public function canBeUnique(): bool
    {
        return false;
    }

    #[\Override]
    public function filterKind(AttributeSettings $settings): FilterKind
    {
        return FilterKind::None;
    }

    #[\Override]
    public function sortable(): bool
    {
        return false;
    }

    #[\Override]
    public function settingsProperties(): array
    {
        return [];
    }

    #[\Override]
    public function icon(): string
    {
        return 'su-tag';
    }
}

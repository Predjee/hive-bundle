<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\AttributeType;

/**
 * How a property type appears in the admin: its settings on the property form and its field on the product form.
 *
 * @api
 */
interface AdminAttributeTypeInterface
{
    /**
     * @return list<array<string, mixed>> Sulu form properties of the type's settings, named after their settings key
     */
    public function settingsProperties(): array;

    /**
     * @return array<string, mixed> the Sulu form property of a value; name, title and required are set by the catalogue
     */
    public function valueProperty(AttributeSettings $settings): array;

    /**
     * Translation key (domain `admin`, EN and NL) of the word editors pick the type by.
     */
    public function labelKey(): string;

    /**
     * Such as `su-tag`.
     */
    public function icon(): string;
}

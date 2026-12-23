<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\AttributeType;

/**
 * The rules of a property type: how its value is stored, what an editor may enter, and what it supports.
 *
 * @api
 */
interface AttributeTypeDefinitionInterface
{
    /**
     * @return non-empty-list<ValuePart>
     */
    public function valueParts(AttributeSettings $settings): array;

    /**
     * Several values in order, such as several choices or images.
     */
    public function multiple(AttributeSettings $settings): bool;

    /**
     * Whether the property offers choices an administrator defines; its values are then options.
     */
    public function usesChoices(): bool;

    /**
     * @param array<string, mixed> $input the settings an administrator entered
     *
     * @throws InvalidAttributeInput
     */
    public function normaliseSettings(array $input): AttributeSettings;

    /**
     * Turns what an editor entered into the stored value; an empty input gives an empty value.
     *
     * @throws InvalidAttributeInput
     */
    public function denormalise(mixed $input, AttributeSettings $settings): AttributeValue;

    /**
     * The value as the admin and the API read it, the inverse of {@see self::denormalise()}.
     */
    public function normalise(AttributeValue $value, AttributeSettings $settings): mixed;

    /**
     * @return list<string> settings keys that change what stored values mean, so they cannot change once values exist
     */
    public function fixedSettings(): array;

    public function canBeAxis(): bool;

    public function canBeUnique(): bool;

    public function filterKind(AttributeSettings $settings): FilterKind;

    public function sortable(): bool;
}

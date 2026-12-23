<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\AttributeType;

use Yiggle\Hive\Catalog\Domain\AttributeType\AbstractAttributeType;
use Yiggle\Hive\Catalog\Domain\AttributeType\AsAttributeType;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeSettings;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\FilterKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentationContext;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentedValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\ValuePart;

/**
 * Several of the choices an administrator defined, in the order chosen.
 *
 * @internal
 */
#[AsAttributeType(self::KEY)]
final class ChoicesType extends AbstractAttributeType
{
    public const string KEY = 'choices';

    #[\Override]
    public function valueParts(AttributeSettings $settings): array
    {
        return [ValuePart::single(StorageKind::Option)];
    }

    #[\Override]
    public function multiple(AttributeSettings $settings): bool
    {
        return true;
    }

    #[\Override]
    public function usesChoices(): bool
    {
        return true;
    }

    #[\Override]
    public function normaliseSettings(array $input): AttributeSettings
    {
        return AttributeSettings::of([
            'max' => SettingsInput::of($input)->int('max', 1, 100),
        ]);
    }

    #[\Override]
    public function denormalise(mixed $input, AttributeSettings $settings): AttributeValue
    {
        $ids = OptionInput::ids($input, $settings->int('max'));

        return AttributeValue::list(array_map(StoredValue::option(...), $ids));
    }

    /**
     * @return list<string>
     */
    #[\Override]
    public function normalise(AttributeValue $value, AttributeSettings $settings): array
    {
        return array_map(static fn (StoredValue $option): string => $option->asString(), $value->all());
    }

    #[\Override]
    public function filterKind(AttributeSettings $settings): FilterKind
    {
        return FilterKind::Choice;
    }

    #[\Override]
    public function settingsProperties(): array
    {
        return [SettingsProperties::number('max', 'yiggle_hive.catalog.setting.max_choices')];
    }

    #[\Override]
    public function valueProperty(AttributeSettings $settings): array
    {
        return [
            'type' => 'select',
        ];
    }

    #[\Override]
    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.type.choices';
    }

    #[\Override]
    public function icon(): string
    {
        return 'su-check-square';
    }

    #[\Override]
    public function present(AttributeValue $value, PresentationContext $context): PresentedValue
    {
        $ids = $this->normalise($value, $context->settings);
        if ($ids === []) {
            return PresentedValue::none();
        }

        return new PresentedValue(implode(', ', array_map($context->optionLabel(...), $ids)), $ids);
    }
}

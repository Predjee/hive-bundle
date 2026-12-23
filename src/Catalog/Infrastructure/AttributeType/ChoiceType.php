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
 * One of the choices an administrator defined. The catalogue checks that the chosen option belongs to the property.
 *
 * @internal
 */
#[AsAttributeType(self::KEY)]
final class ChoiceType extends AbstractAttributeType
{
    public const string KEY = 'choice';

    #[\Override]
    public function valueParts(AttributeSettings $settings): array
    {
        return [ValuePart::single(StorageKind::Option)];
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
            'display' => SettingsInput::of($input)->oneOf('display', ['list', 'swatches'], 'list'),
        ]);
    }

    #[\Override]
    public function denormalise(mixed $input, AttributeSettings $settings): AttributeValue
    {
        if ($input === null || $input === '') {
            return AttributeValue::empty();
        }

        return AttributeValue::of(StoredValue::option(OptionInput::id($input)));
    }

    #[\Override]
    public function normalise(AttributeValue $value, AttributeSettings $settings): ?string
    {
        return $value->first()?->asString();
    }

    #[\Override]
    public function canBeAxis(): bool
    {
        return true;
    }

    #[\Override]
    public function filterKind(AttributeSettings $settings): FilterKind
    {
        return FilterKind::Choice;
    }

    #[\Override]
    public function sortable(): bool
    {
        return true;
    }

    #[\Override]
    public function settingsProperties(): array
    {
        return [SettingsProperties::select('display', 'yiggle_hive.catalog.setting.display', [
            'list' => 'yiggle_hive.catalog.setting.display_list',
            'swatches' => 'yiggle_hive.catalog.setting.display_swatches',
        ])];
    }

    #[\Override]
    public function valueProperty(AttributeSettings $settings): array
    {
        return [
            'type' => 'single_select',
        ];
    }

    #[\Override]
    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.type.choice';
    }

    #[\Override]
    public function icon(): string
    {
        return 'su-list-ul';
    }

    #[\Override]
    public function present(AttributeValue $value, PresentationContext $context): PresentedValue
    {
        $option = $value->first()?->asString();

        return $option === null ? PresentedValue::none() : new PresentedValue($context->optionLabel($option), $option);
    }
}

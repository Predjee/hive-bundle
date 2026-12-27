<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\AttributeType;

use Yiggle\Hive\Catalog\Domain\AttributeType\AbstractAttributeType;
use Yiggle\Hive\Catalog\Domain\AttributeType\AsAttributeType;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeSettings;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\FilterKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentationContext;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentedValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\ValuePart;

/**
 * @internal
 */
#[AsAttributeType(self::KEY)]
final class YesNoType extends AbstractAttributeType
{
    public const string KEY = 'yes_no';

    #[\Override]
    public function valueParts(AttributeSettings $settings): array
    {
        return [ValuePart::single(StorageKind::Boolean)];
    }

    #[\Override]
    public function normaliseSettings(array $input): AttributeSettings
    {
        $settings = SettingsInput::of($input);

        return AttributeSettings::of([
            'yes' => $settings->string('yes', 60),
            'no' => $settings->string('no', 60),
        ]);
    }

    #[\Override]
    public function denormalise(mixed $input, AttributeSettings $settings): AttributeValue
    {
        if ($input === null || $input === '') {
            return AttributeValue::empty();
        }
        $answer = filter_var($input, \FILTER_VALIDATE_BOOL, \FILTER_NULL_ON_FAILURE);
        if ($answer === null) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.not_yes_or_no');
        }

        return AttributeValue::of(StoredValue::boolean($answer));
    }

    #[\Override]
    public function normalise(AttributeValue $value, AttributeSettings $settings): ?bool
    {
        return $value->first()?->asBoolean();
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
        return [
            SettingsProperties::text('yes', 'yiggle_hive.catalog.setting.yes_label'),
            SettingsProperties::text('no', 'yiggle_hive.catalog.setting.no_label'),
        ];
    }

    #[\Override]
    public function valueProperty(AttributeSettings $settings): array
    {
        return [
            'type' => 'checkbox',
        ];
    }

    #[\Override]
    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.type.yes_no';
    }

    /**
     * The text is the property's own word for yes or no; the catalogue translates an empty one.
     */
    #[\Override]
    public function present(AttributeValue $value, PresentationContext $context): PresentedValue
    {
        $answer = $value->first()?->asBoolean();
        if ($answer === null) {
            return PresentedValue::none();
        }

        return new PresentedValue($context->settings->string($answer ? 'yes' : 'no'), $answer);
    }
}

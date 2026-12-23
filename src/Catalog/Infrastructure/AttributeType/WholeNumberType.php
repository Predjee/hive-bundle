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
 * @internal
 */
#[AsAttributeType(self::KEY)]
final class WholeNumberType extends AbstractAttributeType
{
    public const string KEY = 'whole_number';

    #[\Override]
    public function valueParts(AttributeSettings $settings): array
    {
        return [ValuePart::single(StorageKind::Integer)];
    }

    #[\Override]
    public function normaliseSettings(array $input): AttributeSettings
    {
        return AttributeSettings::of(NumberBounds::settings($input, 0) + [
            'suffix' => SettingsInput::of($input)->string('suffix', 20),
        ]);
    }

    #[\Override]
    public function denormalise(mixed $input, AttributeSettings $settings): AttributeValue
    {
        if ($input === null || $input === '') {
            return AttributeValue::empty();
        }

        return AttributeValue::of(StoredValue::integer(NumberBounds::check(Decimal::scaled($input, 0), $settings, 0)));
    }

    #[\Override]
    public function normalise(AttributeValue $value, AttributeSettings $settings): ?int
    {
        return $value->first()?->asInteger();
    }

    #[\Override]
    public function canBeUnique(): bool
    {
        return true;
    }

    #[\Override]
    public function filterKind(AttributeSettings $settings): FilterKind
    {
        return FilterKind::Range;
    }

    #[\Override]
    public function sortable(): bool
    {
        return true;
    }

    #[\Override]
    public function settingsProperties(): array
    {
        return NumberBounds::properties();
    }

    #[\Override]
    public function valueProperty(AttributeSettings $settings): array
    {
        return [
            'type' => 'number',
        ];
    }

    #[\Override]
    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.type.whole_number';
    }

    #[\Override]
    public function present(AttributeValue $value, PresentationContext $context): PresentedValue
    {
        $number = $value->first()?->asInteger();

        return $number === null ? PresentedValue::none() : new PresentedValue(NumberText::of($number, 0, $context->locale, $context->settings->string('suffix')), $number);
    }
}

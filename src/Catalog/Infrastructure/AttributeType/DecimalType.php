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
 * A number with a fixed number of decimals, stored as a whole number at that scale.
 *
 * @internal
 */
#[AsAttributeType(self::KEY)]
final class DecimalType extends AbstractAttributeType
{
    public const string KEY = 'decimal';

    public const int DEFAULT_SCALE = 2;

    #[\Override]
    public function valueParts(AttributeSettings $settings): array
    {
        return [ValuePart::single(StorageKind::Integer)];
    }

    #[\Override]
    public function normaliseSettings(array $input): AttributeSettings
    {
        $scale = (int) SettingsInput::of($input)->int('scale', 1, 6, self::DEFAULT_SCALE);

        return AttributeSettings::of(NumberBounds::settings($input, $scale) + [
            'scale' => $scale,
            'suffix' => SettingsInput::of($input)->string('suffix', 20),
        ]);
    }

    #[\Override]
    public function denormalise(mixed $input, AttributeSettings $settings): AttributeValue
    {
        if ($input === null || $input === '') {
            return AttributeValue::empty();
        }
        $scale = self::scale($settings);

        return AttributeValue::of(StoredValue::integer(NumberBounds::check(Decimal::scaled($input, $scale), $settings, $scale)));
    }

    #[\Override]
    public function normalise(AttributeValue $value, AttributeSettings $settings): ?string
    {
        $number = $value->first()?->asInteger();

        return $number === null ? null : Decimal::text($number, self::scale($settings), self::scale($settings));
    }

    #[\Override]
    public function fixedSettings(): array
    {
        return ['scale'];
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
        return [SettingsProperties::number('scale', 'yiggle_hive.catalog.setting.scale'), ...NumberBounds::properties()];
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
        return 'yiggle_hive.catalog.type.decimal';
    }

    #[\Override]
    public function present(AttributeValue $value, PresentationContext $context): PresentedValue
    {
        $number = $value->first()?->asInteger();
        $scale = self::scale($context->settings);

        return $number === null ? PresentedValue::none() : new PresentedValue(NumberText::of($number, $scale, $context->locale, $context->settings->string('suffix')), Decimal::text($number, $scale, $scale));
    }

    public static function scale(AttributeSettings $settings): int
    {
        return $settings->int('scale') ?? self::DEFAULT_SCALE;
    }
}

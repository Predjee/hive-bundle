<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\AttributeType;

use Yiggle\Hive\Catalog\Application\Measurement\MeasurementRegistry;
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
use Yiggle\Hive\Catalog\Domain\Measurement\Unit;

/**
 * Stored in the family's base unit, so the unit editors enter and visitors read can change without touching values,
 * and products compare whatever unit they were entered in.
 *
 * @internal
 */
#[AsAttributeType(self::KEY)]
final class MeasurementType extends AbstractAttributeType
{
    public const string KEY = 'measurement';

    public function __construct(
        private readonly MeasurementRegistry $measurements,
    ) {
    }

    #[\Override]
    public function valueParts(AttributeSettings $settings): array
    {
        return [ValuePart::single(StorageKind::Integer)];
    }

    #[\Override]
    public function normaliseSettings(array $input): AttributeSettings
    {
        $settings = SettingsInput::of($input);
        $family = $settings->oneOf('family', array_keys($this->measurements->all()), '');
        $units = array_map(static fn (Unit $unit): string => $unit->code, $this->measurements->family($family)?->units() ?? []);
        if ($units === []) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.measurement_family_required');
        }

        return AttributeSettings::of([
            'family' => $family,
            'unit' => $settings->oneOf('unit', $units, $units[0]),
            'decimals' => $settings->int('decimals', 0, 6, 0),
        ]);
    }

    #[\Override]
    public function denormalise(mixed $input, AttributeSettings $settings): AttributeValue
    {
        if ($input === null || $input === '') {
            return AttributeValue::empty();
        }
        Decimal::scaled($input, $settings->int('decimals') ?? 0);

        return AttributeValue::of(StoredValue::integer(Decimal::times($input, $this->unit($settings)->factor)));
    }

    #[\Override]
    public function normalise(AttributeValue $value, AttributeSettings $settings): ?string
    {
        $base = $value->first()?->asInteger();

        return $base === null ? null : Decimal::text($this->inUnit($base, $settings), $settings->int('decimals') ?? 0);
    }

    #[\Override]
    public function fixedSettings(): array
    {
        return ['family'];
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
        $families = [];
        foreach ($this->measurements->all() as $key => $family) {
            $families[$key] = $family->labelKey();
        }

        return [
            SettingsProperties::select('family', 'yiggle_hive.catalog.setting.family', $families),
            SettingsProperties::text('unit', 'yiggle_hive.catalog.setting.unit'),
            SettingsProperties::number('decimals', 'yiggle_hive.catalog.setting.decimals'),
        ];
    }

    #[\Override]
    public function valueProperty(AttributeSettings $settings): array
    {
        return [
            'type' => 'number',
            'suffix' => $this->unit($settings)->symbol,
        ];
    }

    #[\Override]
    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.type.measurement';
    }

    #[\Override]
    public function present(AttributeValue $value, PresentationContext $context): PresentedValue
    {
        $base = $value->first()?->asInteger();
        if ($base === null) {
            return PresentedValue::none();
        }
        $decimals = $context->settings->int('decimals') ?? 0;

        return new PresentedValue(NumberText::of($this->inUnit($base, $context->settings), $decimals, $context->locale, $this->unit($context->settings)->symbol), $base, $context->settings->string('family'));
    }

    /**
     * The base value in the property's unit, scaled by its decimals and rounded half up.
     */
    private function inUnit(int $base, AttributeSettings $settings): int
    {
        $factor = $this->unit($settings)->factor;
        $scaled = $base * 10 ** ($settings->int('decimals') ?? 0);

        return intdiv($scaled + intdiv($factor, 2) * ($scaled < 0 ? -1 : 1), $factor);
    }

    private function unit(AttributeSettings $settings): Unit
    {
        return $this->measurements->unit($settings->string('family'), $settings->string('unit'))
            ?? throw new \LogicException(\sprintf('Measurement unit "%s" of family "%s" is not registered.', $settings->string('unit'), $settings->string('family')));
    }
}

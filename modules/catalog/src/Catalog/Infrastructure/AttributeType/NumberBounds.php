<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\AttributeType;

use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeSettings;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;

/**
 * The lowest and highest number a property accepts, kept as entered so the settings read back as they were typed.
 *
 * @internal
 */
final class NumberBounds
{
    private function __construct()
    {
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array{min: ?string, max: ?string}
     *
     * @throws InvalidAttributeInput
     */
    public static function settings(array $input, int $scale): array
    {
        $min = self::optional($input['min'] ?? null, $scale);
        $max = self::optional($input['max'] ?? null, $scale);
        if ($min !== null && $max !== null && $min > $max) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.min_above_max');
        }

        return [
            'min' => $min === null ? null : Decimal::text($min, $scale),
            'max' => $max === null ? null : Decimal::text($max, $scale),
        ];
    }

    /**
     * @throws InvalidAttributeInput
     */
    public static function check(int $value, AttributeSettings $settings, int $scale): int
    {
        $min = $settings->string('min');
        $max = $settings->string('max');
        if (($min !== '' && $value < Decimal::scaled($min, $scale)) || ($max !== '' && $value > Decimal::scaled($max, $scale))) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.out_of_bounds', [
                '{min}' => $min === '' ? '…' : $min,
                '{max}' => $max === '' ? '…' : $max,
            ]);
        }

        return $value;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function properties(): array
    {
        return [
            SettingsProperties::number('min', 'yiggle_hive.catalog.setting.min'),
            SettingsProperties::number('max', 'yiggle_hive.catalog.setting.max'),
            SettingsProperties::text('suffix', 'yiggle_hive.catalog.setting.suffix'),
        ];
    }

    private static function optional(mixed $value, int $scale): ?int
    {
        return $value === null || $value === '' ? null : Decimal::scaled($value, $scale);
    }
}

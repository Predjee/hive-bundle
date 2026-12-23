<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\AttributeType;

use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeSettings;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;

/**
 * The lowest and highest number a property accepts, kept at the property's scale.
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
     * @return array{min: ?int, max: ?int}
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
            'min' => $min,
            'max' => $max,
        ];
    }

    /**
     * @throws InvalidAttributeInput
     */
    public static function check(int $value, AttributeSettings $settings, int $scale): int
    {
        $min = $settings->int('min');
        $max = $settings->int('max');
        if (($min !== null && $value < $min) || ($max !== null && $value > $max)) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.out_of_bounds', [
                '{min}' => $min === null ? '…' : Decimal::text($min, $scale),
                '{max}' => $max === null ? '…' : Decimal::text($max, $scale),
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

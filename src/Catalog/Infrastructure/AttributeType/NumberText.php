<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\AttributeType;

/**
 * A number as a visitor in the locale reads it: `1.234,5 kg` in Dutch.
 *
 * @internal
 */
final class NumberText
{
    private function __construct()
    {
    }

    public static function of(int $scaled, int $scale, string $locale, ?string $suffix = null): string
    {
        $formatter = new \NumberFormatter($locale, \NumberFormatter::DECIMAL);
        $formatter->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, 0);
        $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, $scale);
        $text = (string) $formatter->format((float) Decimal::text($scaled, $scale));

        return $suffix === null || $suffix === '' ? $text : $text . ' ' . $suffix;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\AttributeType;

use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;

/**
 * Decimals as whole numbers, so a value is stored and compared exactly: `12.5` at scale 2 is `1250`.
 *
 * @internal
 */
final class Decimal
{
    private function __construct()
    {
    }

    /**
     * @throws InvalidAttributeInput
     */
    public static function scaled(mixed $input, int $scale): int
    {
        [$digits, $decimals] = self::parse($input);
        if ($decimals > $scale) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.too_many_decimals', [
                '{max}' => $scale,
            ]);
        }

        return self::checked($digits * 10 ** ($scale - $decimals));
    }

    /**
     * The input times a factor, as long as the result is whole: `1.25` kg at 1 000 000 mg per kg is `1250000`.
     *
     * @throws InvalidAttributeInput
     */
    public static function times(mixed $input, int $factor): int
    {
        [$digits, $decimals] = self::parse($input);
        $product = self::checked($digits * $factor);
        $divisor = 10 ** $decimals;
        if ($product % $divisor !== 0) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.too_precise');
        }

        return intdiv($product, $divisor);
    }

    /**
     * `1250` at scale 2 is `12.50`; the decimals shown are at most `$scale`, trailing zeros past `$minimum` dropped.
     */
    public static function text(int $scaled, int $scale, int $minimum = 0): string
    {
        $sign = $scaled < 0 ? '-' : '';
        $digits = str_pad((string) abs($scaled), $scale + 1, '0', \STR_PAD_LEFT);
        $whole = substr($digits, 0, \strlen($digits) - $scale);
        $fraction = rtrim(substr($digits, \strlen($digits) - $scale), '0');
        $fraction = str_pad($fraction, min($minimum, $scale), '0');

        return $sign . $whole . ($fraction === '' ? '' : '.' . $fraction);
    }

    /**
     * @return array{int, int} the digits as one whole number, and how many of them are decimals
     *
     * @throws InvalidAttributeInput
     */
    private static function parse(mixed $input): array
    {
        if (\is_int($input)) {
            return [$input, 0];
        }
        $text = \is_float($input) ? rtrim(rtrim(number_format($input, 6, '.', ''), '0'), '.') : (\is_string($input) ? str_replace(',', '.', trim($input)) : '');
        if (preg_match('/^(-?)(\d{1,15})(?:\.(\d{1,6}))?$/D', $text, $match) !== 1) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.not_a_number');
        }
        $decimals = $match[3] ?? '';

        return [(int) ($match[1] . $match[2] . $decimals), \strlen($decimals)];
    }

    private static function checked(int|float $value): int
    {
        if (! \is_int($value)) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.number_too_large');
        }

        return $value;
    }
}

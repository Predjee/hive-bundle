<?php

declare(strict_types=1);

namespace Yiggle\HiveStripe;

use Yiggle\Hive\Shared\Domain\Money\Currency;

/**
 * Amounts as Stripe counts them. It has its own idea of the decimals of some currencies: rupiah in hundredths, for one.
 *
 * @internal
 */
final class StripeAmount
{
    private const array WITHOUT_DECIMALS = ['BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'VND', 'VUV', 'XAF', 'XOF', 'XPF'];

    private const array WITH_THREE = ['BHD', 'JOD', 'KWD', 'OMR', 'TND'];

    private function __construct()
    {
    }

    public static function of(int $minor, string $currency): int
    {
        return self::shift($minor, self::digits($currency) - Currency::of($currency)->fractionDigits);
    }

    public static function toMinor(int $amount, string $currency): int
    {
        return self::shift($amount, Currency::of($currency)->fractionDigits - self::digits($currency));
    }

    private static function digits(string $currency): int
    {
        $code = strtoupper($currency);

        return match (true) {
            \in_array($code, self::WITHOUT_DECIMALS, true) => 0,
            \in_array($code, self::WITH_THREE, true) => 3,
            default => 2,
        };
    }

    private static function shift(int $amount, int $digits): int
    {
        return $digits >= 0 ? $amount * 10 ** $digits : (int) round($amount / 10 ** -$digits);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Money;

use Yiggle\Hive\Shared\Domain\Money\Currency;

/**
 * @internal
 */
final readonly class MoneyFormatter
{
    public function format(int $minor, string $currency, string $locale): string
    {
        $formatter = new \NumberFormatter($locale, \NumberFormatter::CURRENCY);
        $currency = Currency::of($currency);

        return (string) $formatter->formatCurrency((float) $currency->toDecimal($minor), $currency->code);
    }

    /**
     * Without the currency, for beside a total that has it: "12,50" in Dutch, "12.50" in English.
     */
    public function amount(int $minor, Currency $currency, string $locale): string
    {
        $formatter = new \NumberFormatter($locale, \NumberFormatter::DECIMAL);
        $formatter->setAttribute(\NumberFormatter::FRACTION_DIGITS, $currency->fractionDigits);

        return (string) $formatter->format((float) $currency->toDecimal($minor));
    }
}

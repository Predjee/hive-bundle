<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Money;

/**
 * Amounts are stored in whole minor units; turns them into decimals and back without floats.
 *
 * @api
 */
final readonly class Currency
{
    /**
     * In minor units. JavaScript and a database still count exactly with it.
     */
    private const int MOST = 1_000_000_000_000_000;

    /**
     * A sign, a currency on either side, thousands apart with spaces or apostrophes, and one comma or dot.
     */
    private const string TYPED = '/^(?!.*-.*-)\s*(?<before>-?)\s*(?:[\p{L}\p{Sc}]{1,4}\.?\s*)?(?<sign>-?)\s*(?<whole>\d{1,3}(?:[\s\'’]\d{3})+|\d*)(?:[.,](?<fraction>\d*))?\s*(?:[\p{L}\p{Sc}]{1,4}\.?)?\s*$/Du';

    /**
     * Currencies whose minor unit is not two decimals, as CLDR (and so Symfony Intl) counts them.
     */
    private const array FRACTION_DIGITS = [
        'ADP' => 0,
        'AFN' => 0,
        'ALL' => 0,
        'BIF' => 0,
        'BYR' => 0,
        'CLP' => 0,
        'COP' => 0,
        'DJF' => 0,
        'ESP' => 0,
        'GNF' => 0,
        'HUF' => 0,
        'IDR' => 0,
        'IQD' => 0,
        'IRR' => 0,
        'ISK' => 0,
        'ITL' => 0,
        'JPY' => 0,
        'KMF' => 0,
        'KPW' => 0,
        'KRW' => 0,
        'LAK' => 0,
        'LBP' => 0,
        'LUF' => 0,
        'MGA' => 0,
        'MGF' => 0,
        'MMK' => 0,
        'MRO' => 0,
        'PYG' => 0,
        'RWF' => 0,
        'SLL' => 0,
        'SOS' => 0,
        'STD' => 0,
        'SYP' => 0,
        'TMM' => 0,
        'TRL' => 0,
        'UGX' => 0,
        'UYI' => 0,
        'VND' => 0,
        'VUV' => 0,
        'XAF' => 0,
        'XOF' => 0,
        'XPF' => 0,
        'YER' => 0,
        'ZMK' => 0,
        'ZWD' => 0,
        'BHD' => 3,
        'JOD' => 3,
        'KWD' => 3,
        'LYD' => 3,
        'OMR' => 3,
        'TND' => 3,
        'CLF' => 4,
        'UYW' => 4,
    ];

    public int $fractionDigits;

    private function __construct(
        public string $code,
    ) {
        $this->fractionDigits = self::FRACTION_DIGITS[$code] ?? 2;
    }

    public static function of(string $code): self
    {
        $code = strtoupper(trim($code));
        if (preg_match('/^[A-Z]{3}$/D', $code) !== 1) {
            throw new \InvalidArgumentException(\sprintf('"%s" is not an ISO 4217 currency code.', $code));
        }

        return new self($code);
    }

    /**
     * As {@see read()}, with zero for what is no amount.
     */
    public function toMinor(mixed $decimal): int
    {
        return $this->read($decimal) ?? 0;
    }

    /**
     * An amount as people type it in whole minor units, rounded half away from zero beyond the currency's decimals: "12.50",
     * "12,5", "€ 1000", "12 kr", "1 000,50", 12. One comma or dot is the decimal sign.
     *
     * @return int|null null for anything else, also for nothing at all and for more than any amount is
     */
    public function read(mixed $decimal): ?int
    {
        return $this->readWith($decimal, $this->fractionDigits);
    }

    public static function isPositive(mixed $decimal): bool
    {
        return (new self('XXX')->readWith($decimal, 8) ?? 0) > 0;
    }

    /**
     * Whole minor units as a decimal with the currency's decimals and a dot: `12.50`, `1000`, `1.250`.
     */
    public function toDecimal(int $minor): string
    {
        $digits = str_pad((string) abs($minor), $this->fractionDigits + 1, '0', \STR_PAD_LEFT);
        $whole = $this->fractionDigits === 0 ? $digits : substr($digits, 0, -$this->fractionDigits);
        $decimal = $this->fractionDigits === 0 ? $whole : $whole . '.' . substr($digits, -$this->fractionDigits);

        return ($minor < 0 ? '-' : '') . $decimal;
    }

    private function readWith(mixed $decimal, int $digits): ?int
    {
        $text = self::decimalText($decimal, $digits);
        if ($text === null || preg_match(self::TYPED, $text, $parts) !== 1) {
            return null;
        }
        $whole = preg_replace('/\D/', '', $parts['whole']) ?? '';
        $fraction = $parts['fraction'] ?? '';
        if ($whole === '' && $fraction === '') {
            return null;
        }
        $minor = (int) (($whole === '' ? '0' : $whole) . str_pad(substr($fraction, 0, $digits), $digits, '0'));
        if ($minor > self::MOST) {
            return null;
        }
        // Rounded half up on the first digit beyond the currency's.
        $minor += ((int) ($fraction[$digits] ?? '0')) >= 5 ? 1 : 0;

        return $parts['before'] . $parts['sign'] === '-' ? -$minor : $minor;
    }

    /**
     * A float keeps two digits beyond the currency's, so rounding sees the digit that decides it.
     */
    private static function decimalText(mixed $decimal, int $digits): ?string
    {
        return match (true) {
            \is_int($decimal) => (string) $decimal,
            \is_float($decimal) => number_format($decimal, $digits + 2, '.', ''),
            \is_string($decimal) => $decimal,
            default => null,
        };
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

/**
 * A line with its net amount. The net price is derived from it, never stored, so quantity times price always gives the
 * line: a negative line, such as a discount, has a negative quantity, because a price is never negative.
 *
 * @api
 */
final readonly class EInvoiceLine
{
    private function __construct(
        public string $name,
        public int $quantity,
        public string $unitCode,
        public int $netMinor,
        public ?string $taxCategory,
        public int $taxRatePpm,
    ) {
    }

    /**
     * @param string|null $taxCategory UNCL 5305, null when the invoice does not say
     */
    public static function of(string $name, int $quantity, string $unitCode, int $netMinor, ?string $taxCategory, int $taxRatePpm): self
    {
        $units = max(1, abs($quantity));

        return new self($name, $netMinor < 0 ? -$units : $units, $unitCode, $netMinor, $taxCategory, $taxRatePpm);
    }

    /**
     * The net price per unit in minor units, with the given extra decimals, rounded half up.
     */
    public function netPriceMinor(int $extraDecimals): int
    {
        $units = abs($this->quantity);

        return intdiv(2 * abs($this->netMinor) * 10 ** $extraDecimals + $units, 2 * $units);
    }
}

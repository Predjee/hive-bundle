<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\Application;

use Yiggle\Hive\Form\Domain\Receipt\ReceiptLine;
use Yiggle\Hive\Form\Domain\Vat\VatPart;
use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shared\Domain\Tax\TaxDecision;
use Yiggle\Hive\Shared\Domain\Tax\TaxScheme;

/**
 * @internal
 */
final readonly class TaxedLine
{
    /**
     * @param \Closure(PricedAmount): ReceiptLine $line
     * @param int|null $units set when the price loses the seller's tax for a buyer who pays none
     */
    public function __construct(
        public int $minor,
        public TaxCategory $category,
        public bool $includesTax,
        public SupplyKind $supplyKind,
        public \Closure $line,
        public ?int $units = null,
    ) {
    }

    /**
     * Whether the buyer pays no tax on a price that holds the seller's: reverse charged or exported.
     */
    public function losesTax(TaxDecision $tax): bool
    {
        return $this->units !== null && $this->includesTax && \in_array($tax->scheme, [TaxScheme::ReverseCharge, TaxScheme::ZeroRated], true);
    }

    /**
     * Its amount without the seller's own tax, per unit so the lines of an invoice add up; null when it keeps it.
     */
    public function withoutTax(TaxDecision $tax, TaxDecision $home): ?PricedAmount
    {
        if ($this->units === null || ! $this->losesTax($tax)) {
            return null;
        }
        $unit = VatPart::forLine($home, intdiv($this->minor, $this->units), true)->netMinor();
        $part = VatPart::forLine($tax, $unit * $this->units, false);

        return new PricedAmount($part->grossMinor, [$part], false, $unit);
    }
}

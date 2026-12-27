<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

use Yiggle\Hive\Invoicing\Domain\Model\InvoiceTaxCategory;

/**
 * The lines with the tax per category and rate, and the totals they add up to.
 *
 * @api
 */
final readonly class EInvoiceLines
{
    /**
     * @param list<EInvoiceLine>        $items
     * @param list<EInvoiceTaxSubtotal> $taxSubtotals
     */
    public function __construct(
        public array $items,
        public array $taxSubtotals,
    ) {
    }

    public function netMinor(): int
    {
        return array_sum(array_map(static fn (EInvoiceLine $line): int => $line->netMinor, $this->items));
    }

    public function taxMinor(): int
    {
        return array_sum(array_map(static fn (EInvoiceTaxSubtotal $subtotal): int => $subtotal->taxMinor, $this->taxSubtotals));
    }

    public function totalMinor(): int
    {
        return $this->netMinor() + $this->taxMinor();
    }

    /**
     * @param string $category UNCL 5305
     */
    public function hasCategory(string $category): bool
    {
        return array_any($this->items, static fn (EInvoiceLine $line): bool => $line->taxCategory === $category);
    }

    public function hasLineWithoutCategory(): bool
    {
        return array_any($this->items, static fn (EInvoiceLine $line): bool => $line->taxCategory === null);
    }

    /**
     * A supply outside the scope of VAT names no VAT number.
     */
    public function namesVatNumbers(): bool
    {
        return ! $this->hasCategory(InvoiceTaxCategory::OutsideScope->value);
    }

    /**
     * Goods sent to a business in another EU country.
     */
    public function shipGoodsWithinEu(): bool
    {
        return $this->hasCategory(InvoiceTaxCategory::IntraCommunitySupply->value);
    }

    public function areReverseCharged(): bool
    {
        return $this->hasCategory(InvoiceTaxCategory::ReverseCharge->value) || $this->shipGoodsWithinEu();
    }
}

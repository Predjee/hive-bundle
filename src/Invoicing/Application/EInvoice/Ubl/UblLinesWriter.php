<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Ubl;

use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDocument;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceLine;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceTaxSubtotal;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceTaxCategory;
use Yiggle\Hive\Shared\Domain\Tax\TaxDecision;

/**
 * The tax total with its breakdown, the monetary totals and the lines.
 *
 * @internal
 */
final readonly class UblLinesWriter
{
    private const string VAT = 'VAT';

    public function taxTotal(UblDocument $ubl, EInvoiceDocument $document): void
    {
        $total = $ubl->group($ubl->root, 'TaxTotal');
        $ubl->amount($total, 'TaxAmount', $document->lines->taxMinor());
        foreach ($document->lines->taxSubtotals as $subtotal) {
            $element = $ubl->group($total, 'TaxSubtotal');
            $ubl->amount($element, 'TaxableAmount', $subtotal->taxableMinor);
            $ubl->amount($element, 'TaxAmount', $subtotal->taxMinor);
            $this->category($ubl, $element, 'TaxCategory', $subtotal->category, $subtotal->ratePpm, $subtotal);
        }
    }

    public function monetaryTotal(UblDocument $ubl, EInvoiceDocument $document): void
    {
        $total = $ubl->group($ubl->root, 'LegalMonetaryTotal');
        $ubl->amount($total, 'LineExtensionAmount', $document->lines->netMinor());
        $ubl->amount($total, 'TaxExclusiveAmount', $document->lines->netMinor());
        $ubl->amount($total, 'TaxInclusiveAmount', $document->lines->totalMinor());
        if ($document->prepaidMinor() !== 0) {
            $ubl->amount($total, 'PrepaidAmount', $document->prepaidMinor());
        }
        $ubl->amount($total, 'PayableAmount', $document->amountDueMinor());
    }

    public function lines(UblDocument $ubl, EInvoiceDocument $document): void
    {
        $prefix = $document->header->isCreditNote() ? 'CreditNote' : 'Invoice';
        $quantity = $document->header->isCreditNote() ? 'CreditedQuantity' : 'InvoicedQuantity';
        foreach ($document->lines->items as $index => $line) {
            $element = $ubl->group($ubl->root, $prefix . 'Line');
            $ubl->value($element, 'ID', (string) ($index + 1));
            $ubl->value($element, $quantity, (string) $line->quantity, [
                'unitCode' => $line->unitCode,
            ]);
            $ubl->amount($element, 'LineExtensionAmount', $line->netMinor);
            $this->item($ubl, $element, $line);
            $ubl->price($ubl->group($element, 'Price'), $line);
        }
    }

    private function item(UblDocument $ubl, \DOMElement $line, EInvoiceLine $of): void
    {
        $item = $ubl->group($line, 'Item');
        $ubl->value($item, 'Name', $of->name);
        $this->category($ubl, $item, 'ClassifiedTaxCategory', $of->taxCategory ?? InvoiceTaxCategory::Standard->value, $of->taxRatePpm);
    }

    /**
     * A supply outside the scope of VAT carries no rate; the breakdown says why a category charges no tax.
     */
    private function category(UblDocument $ubl, \DOMElement $parent, string $name, string $category, int $ratePpm, ?EInvoiceTaxSubtotal $subtotal = null): void
    {
        $element = $ubl->group($parent, $name);
        $ubl->value($element, 'ID', $category);
        if ($category !== InvoiceTaxCategory::OutsideScope->value) {
            $ubl->value($element, 'Percent', TaxDecision::percentageOf($ratePpm));
        }
        $ubl->optional($element, 'TaxExemptionReasonCode', $subtotal?->exemptionReasonCode);
        $ubl->optional($element, 'TaxExemptionReason', $subtotal?->exemptionReason);
        $ubl->value($ubl->group($element, 'TaxScheme'), 'ID', self::VAT);
    }
}

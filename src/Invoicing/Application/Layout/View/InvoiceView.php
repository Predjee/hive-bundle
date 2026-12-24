<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\View;

/**
 * An invoice as an invoice block sees it: every amount, date and label already formatted in the invoice's currency
 * and language, so a block runs no query and does no arithmetic. Every value may come from customer input and is
 * escaped by the template.
 *
 * @api
 */
final readonly class InvoiceView
{
    public string $locale;

    public string $defaultLocale;

    public string $title;

    public string $number;

    public string $date;

    public ?string $creditedNumber;

    /**
     * @var list<InvoiceLineView>
     */
    public array $lines;

    public string $subtotal;

    /**
     * @var list<InvoiceVatRowView>
     */
    public array $vatRows;

    public string $total;

    /**
     * @param InvoicePaymentView|null $payment null when the invoice asks for nothing: paid before it was issued, or a credit note
     */
    public function __construct(
        InvoiceDocumentView $document,
        public InvoiceSellerView $seller,
        public InvoiceBuyerView $buyer,
        InvoiceAmountsView $amounts,
        public ?InvoicePaymentView $payment,
        public InvoiceTaxView $tax,
    ) {
        $this->locale = $document->locale;
        $this->defaultLocale = $document->defaultLocale;
        $this->title = $document->title;
        $this->number = $document->number;
        $this->date = $document->date;
        $this->creditedNumber = $document->creditedNumber;
        $this->lines = $amounts->lines;
        $this->subtotal = $amounts->subtotal;
        $this->vatRows = $amounts->vatRows;
        $this->total = $amounts->total;
    }

    /**
     * A text setting of a block in the invoice's language: one text, or one per locale that falls back to the
     * default locale.
     */
    public function text(mixed $setting): string
    {
        if (\is_string($setting)) {
            return $setting;
        }
        if (! \is_array($setting)) {
            return '';
        }
        $text = $setting[$this->locale] ?? $setting[$this->defaultLocale] ?? '';

        return \is_string($text) ? $text : '';
    }
}

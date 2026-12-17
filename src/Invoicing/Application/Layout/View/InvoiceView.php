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
    /**
     * @param list<InvoiceLineView>   $lines
     * @param list<InvoiceVatRowView> $vatRows
     * @param InvoicePaymentView|null $payment null when the invoice asks for nothing: paid before it was issued, or a credit note
     */
    public function __construct(
        public string $locale,
        public string $defaultLocale,
        public string $title,
        public string $number,
        public string $date,
        public ?string $creditedNumber,
        public InvoiceSellerView $seller,
        public InvoiceBuyerView $buyer,
        public array $lines,
        public string $subtotal,
        public array $vatRows,
        public string $total,
        public ?InvoicePaymentView $payment,
        public bool $chargesTax,
        public bool $reverseCharged,
        public string $taxName,
        public string $taxNameInSentence,
        public string $taxNumberLabel,
    ) {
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

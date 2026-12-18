<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;

/**
 * Which document it is: invoice or credit note, its number and date, its currency, the reference the buyer matches it
 * by, and for a credit note the invoice it corrects.
 *
 * @api
 */
final readonly class EInvoiceHeader
{
    private function __construct(
        public InvoiceType $type,
        public string $number,
        public \DateTimeImmutable $issueDate,
        public string $currency,
        public ?string $buyerReference,
        public ?string $creditedInvoiceNumber,
    ) {
    }

    public static function invoice(string $number, \DateTimeImmutable $issueDate, string $currency, ?string $buyerReference): self
    {
        return new self(InvoiceType::Invoice, $number, $issueDate, $currency, $buyerReference, null);
    }

    public static function creditNote(string $number, string $creditedInvoiceNumber, \DateTimeImmutable $issueDate, string $currency, ?string $buyerReference): self
    {
        return new self(InvoiceType::CreditNote, $number, $issueDate, $currency, $buyerReference, $creditedInvoiceNumber);
    }

    public function isCreditNote(): bool
    {
        return $this->type === InvoiceType::CreditNote;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

/**
 * An issued invoice or credit note in the terms of EN 16931, independent of any format or network. Every format is
 * written from it, so each says what the PDF says. Amounts are in minor units; a credit note's are positive.
 *
 * @api
 */
final readonly class EInvoiceDocument
{
    public function __construct(
        public EInvoiceHeader $header,
        public EInvoiceParty $seller,
        public EInvoiceParty $buyer,
        public EInvoiceLines $lines,
        public ?EInvoicePayment $payment = null,
        public ?EInvoiceAttachment $copy = null,
    ) {
        if ($header->isCreditNote() && $payment !== null) {
            throw new \InvalidArgumentException('A credit note asks for no payment.');
        }
    }

    /**
     * The same document addressed to the buyer where a channel found it.
     */
    public function to(EInvoiceIdentifier $recipient): self
    {
        return new self($this->header, $this->seller, $this->buyer->withElectronicAddress($recipient), $this->lines, $this->payment, $this->copy);
    }

    public function amountDueMinor(): int
    {
        return $this->payment === null ? 0 : $this->payment->amountDueMinor;
    }

    /**
     * What was paid before the document was issued, or refunded before the credit note.
     */
    public function prepaidMinor(): int
    {
        return $this->lines->totalMinor() - $this->amountDueMinor();
    }

    /**
     * Empty when the document is complete enough to send. An e-invoice goes to a business only.
     *
     * @return list<EInvoiceGap>
     */
    public function gaps(): array
    {
        $gaps = [
            EInvoiceGap::SellerAddressIncomplete->value => ! $this->seller->hasNameAndAddress(),
            EInvoiceGap::SellerElectronicAddressMissing->value => $this->seller->electronicAddress === null,
            EInvoiceGap::SellerTaxNumberMissing->value => $this->lines->namesVatNumbers() && $this->seller->vatNumber() === null,
            EInvoiceGap::BuyerIsConsumer->value => ! $this->buyer->isBusiness(),
            EInvoiceGap::BuyerAddressIncomplete->value => ! $this->buyer->hasNameAndAddress(),
            EInvoiceGap::BuyerElectronicAddressMissing->value => $this->buyer->electronicAddress === null,
            EInvoiceGap::BuyerTaxNumberMissing->value => $this->lines->areReverseCharged() && $this->buyer->vatNumber() === null,
            EInvoiceGap::BuyerReferenceMissing->value => $this->header->buyerReference === null,
            EInvoiceGap::TaxCategoryUnknown->value => $this->lines->hasLineWithoutCategory(),
            EInvoiceGap::PaymentAccountMissing->value => $this->payment !== null && $this->payment->account === null,
        ];

        return array_map(EInvoiceGap::from(...), array_keys(array_filter($gaps)));
    }

    public function isComplete(): bool
    {
        return $this->gaps() === [];
    }
}

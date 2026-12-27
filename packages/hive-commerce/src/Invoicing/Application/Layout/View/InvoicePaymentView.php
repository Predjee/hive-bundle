<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\View;

/**
 * What an invoice issued before the money came in asks the customer to pay, as it stood when it was issued.
 *
 * @api
 */
final readonly class InvoicePaymentView
{
    public ?string $bankAccount;

    public ?string $accountHolder;

    public ?string $transferCode;

    /**
     * @param string $terms the payment terms as one sentence in the invoice's language
     */
    public function __construct(
        public string $amountDue,
        public string $dueDate,
        public string $terms,
        public string $reference,
        InvoiceTransferView $transfer = new InvoiceTransferView(),
    ) {
        $this->bankAccount = $transfer->bankAccount;
        $this->accountHolder = $transfer->accountHolder;
        $this->transferCode = $transfer->transferCode;
    }

    /**
     * The same request for what is still open; its QR code asked for the whole amount, so it goes.
     */
    public function withAmountDue(string $amountDue): self
    {
        return new self($amountDue, $this->dueDate, $this->terms, $this->reference, new InvoiceTransferView($this->bankAccount, $this->accountHolder));
    }
}

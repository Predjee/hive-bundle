<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

/**
 * What an invoice still asks to be paid, by when, and to which account.
 *
 * @api
 */
final readonly class EInvoicePayment
{
    public function __construct(
        public int $amountDueMinor,
        public \DateTimeImmutable $dueDate,
        public string $reference,
        public ?EInvoicePaymentAccount $account,
    ) {
    }
}

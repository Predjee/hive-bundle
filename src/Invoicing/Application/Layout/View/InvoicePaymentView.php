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
    /**
     * @param string      $terms       the payment terms as one sentence in the invoice's language
     * @param string|null $bankAccount the seller's account on one line, null when the shop had none
     */
    public function __construct(
        public string $amountDue,
        public string $dueDate,
        public string $terms,
        public string $reference,
        public ?string $bankAccount,
        public ?string $accountHolder,
    ) {
    }
}

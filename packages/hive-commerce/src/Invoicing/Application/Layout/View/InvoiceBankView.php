<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\View;

/**
 * The seller's bank: an IBAN, or for a bank outside SEPA its account number, bank code and name.
 *
 * @api
 */
final readonly class InvoiceBankView
{
    public function __construct(
        public ?string $iban = null,
        public ?string $bic = null,
        public ?string $accountNumber = null,
        public ?string $bankCode = null,
        public ?string $bankName = null,
    ) {
    }
}

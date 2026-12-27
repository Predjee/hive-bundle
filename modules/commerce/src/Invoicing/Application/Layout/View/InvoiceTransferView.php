<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\View;

/**
 * Where to send the money.
 *
 * @api
 */
final readonly class InvoiceTransferView
{
    /**
     * @param string|null $bankAccount  the seller's account on one line, null when the shop had none
     * @param string|null $transferCode the text of an EPC QR code, only for euro to an IBAN in a SEPA country
     */
    public function __construct(
        public ?string $bankAccount = null,
        public ?string $accountHolder = null,
        public ?string $transferCode = null,
    ) {
    }
}

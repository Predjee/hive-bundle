<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\View;

/**
 * The seller as it stood on the invoice when it was issued.
 *
 * @api
 */
final readonly class InvoiceSellerView
{
    public function __construct(
        public ?string $companyName,
        public ?string $address,
        public ?string $postalCode,
        public ?string $city,
        public string $countryName,
        public ?string $taxNumber,
        public ?string $chamberOfCommerceNumber,
        public ?string $iban,
        public ?string $email,
        public ?string $bic = null,
        public ?string $accountNumber = null,
        public ?string $bankCode = null,
        public ?string $bankName = null,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\View;

/**
 * The buyer as it stood on the invoice when it was issued. Invoices issued before 0.8 have no name or street.
 *
 * @api
 */
final readonly class InvoiceBuyerView
{
    public function __construct(
        public ?string $name,
        public ?string $companyName,
        public ?string $street,
        public ?string $postalCode,
        public ?string $city,
        public ?string $countryName,
        public ?string $taxId,
        public ?string $reference,
    ) {
    }
}

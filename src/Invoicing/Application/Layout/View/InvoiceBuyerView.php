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
    public ?string $street;

    public ?string $postalCode;

    public ?string $city;

    public ?string $countryName;

    public function __construct(
        public ?string $name,
        public ?string $companyName,
        InvoiceAddressView $address,
        public ?string $taxId,
        public ?string $reference,
    ) {
        $this->street = $address->street;
        $this->postalCode = $address->postalCode;
        $this->city = $address->city;
        $this->countryName = $address->countryName;
    }
}

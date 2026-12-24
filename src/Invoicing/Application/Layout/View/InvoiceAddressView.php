<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\View;

/**
 * A postal address as the invoice shows it; the country by its name in the invoice's language.
 *
 * @api
 */
final readonly class InvoiceAddressView
{
    public function __construct(
        public ?string $street = null,
        public ?string $postalCode = null,
        public ?string $city = null,
        public ?string $countryName = null,
    ) {
    }
}

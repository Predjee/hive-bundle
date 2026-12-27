<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

/**
 * @api
 */
final readonly class EInvoiceAddress
{
    public function __construct(
        public ?string $street,
        public ?string $postalCode,
        public ?string $city,
        public string $countryCode,
    ) {
    }

    /**
     * Street, postal code and city, which the Dutch rules ask of both parties and a business buyer always has.
     */
    public function isComplete(): bool
    {
        return array_all([$this->street, $this->postalCode, $this->city], static fn (?string $part): bool => trim($part ?? '') !== '');
    }
}

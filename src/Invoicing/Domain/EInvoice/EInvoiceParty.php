<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;

/**
 * Seller or buyer as the e-invoice names them: legal name, address, VAT number, legal registration and the electronic
 * address a network delivers to.
 *
 * @phpstan-import-type Seller from InvoiceInterface
 * @phpstan-import-type Customer from InvoiceInterface
 * @api
 */
final readonly class EInvoiceParty
{
    private const string DUTCH_CHAMBER_OF_COMMERCE = '0106';

    private const string BELGIAN_ENTERPRISE_NUMBER = '0208';

    /**
     * @param string|null $deliveryCountry where goods went, when that is not the buyer's own address
     */
    private function __construct(
        public string $name,
        public EInvoiceAddress $address,
        public ?EInvoiceRegistration $registration,
        public ?EInvoiceIdentifier $electronicAddress,
        public ?string $email,
        public ?string $deliveryCountry = null,
    ) {
    }

    /**
     * @param Seller $seller
     */
    public static function seller(array $seller): self
    {
        $electronicAddress = EInvoiceIdentifier::tryFrom($seller['electronicAddress'] ?? null);
        $legalRegistration = $electronicAddress?->scheme === self::BELGIAN_ENTERPRISE_NUMBER
            ? $electronicAddress
            : self::dutchRegistration($seller['country'], $seller['chamberOfCommerceNumber']);

        return new self(
            name: trim($seller['companyName'] ?? ''),
            address: new EInvoiceAddress($seller['address'], $seller['postalCode'], $seller['city'], $seller['country']),
            registration: new EInvoiceRegistration(self::normalized($seller['taxNumber']), $legalRegistration),
            electronicAddress: $electronicAddress,
            email: $seller['email'],
        );
    }

    /**
     * The buyer's electronic address is the first candidate its registration and tax id give.
     *
     * @param Customer $customer
     */
    public static function buyer(array $customer): self
    {
        $country = $customer['countryCode'] ?? $customer['country'] ?? '';
        $vatNumber = $customer['business'] ? self::normalized($customer['taxId']) : null;
        $chamberOfCommerceNumber = $customer['chamberOfCommerceNumber'] ?? null;

        return new self(
            name: trim($customer['companyName'] ?? $customer['name'] ?? ''),
            address: new EInvoiceAddress($customer['street'] ?? null, $customer['postalCode'] ?? null, $customer['city'] ?? null, $country),
            registration: $customer['business'] ? new EInvoiceRegistration($vatNumber, self::dutchRegistration($country, $chamberOfCommerceNumber)) : null,
            electronicAddress: BuyerElectronicAddresses::candidates($country, $vatNumber, $chamberOfCommerceNumber)[0] ?? null,
            email: null,
            deliveryCountry: $customer['delivery']['countryCode'] ?? null,
        );
    }

    public function withElectronicAddress(EInvoiceIdentifier $address): self
    {
        return new self($this->name, $this->address, $this->registration, $address, $this->email, $this->deliveryCountry);
    }

    /**
     * The addresses a network may know the buyer by, most likely first.
     *
     * @return list<EInvoiceIdentifier>
     */
    public function addressCandidates(): array
    {
        $legalEntity = $this->registration?->legalEntity;

        return BuyerElectronicAddresses::candidates($this->address->countryCode, $this->vatNumber(), $legalEntity?->scheme === self::DUTCH_CHAMBER_OF_COMMERCE ? $legalEntity->id : null);
    }

    public function isBusiness(): bool
    {
        return $this->registration !== null;
    }

    public function vatNumber(): ?string
    {
        return $this->registration?->vatNumber;
    }

    public function hasNameAndAddress(): bool
    {
        return $this->name !== '' && $this->address->isComplete();
    }

    private static function dutchRegistration(string $country, ?string $chamberOfCommerceNumber): ?EInvoiceIdentifier
    {
        $digits = preg_replace('/\D/', '', $chamberOfCommerceNumber ?? '') ?? '';

        return $country === 'NL' && \strlen($digits) === 8 ? EInvoiceIdentifier::of(self::DUTCH_CHAMBER_OF_COMMERCE, $digits) : null;
    }

    private static function normalized(?string $taxNumber): ?string
    {
        $value = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $taxNumber ?? '') ?? '');

        return $value === '' ? null : $value;
    }
}

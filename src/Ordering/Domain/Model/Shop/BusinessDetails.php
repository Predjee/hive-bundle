<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model\Shop;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Shared\Domain\Tax\TaxJurisdiction;

/**
 * Who the seller is and where they are established: the name and address on every invoice, the country and tax number
 * that decide its tax, and the chamber of commerce number.
 *
 * @internal
 */
#[ORM\Embeddable]
final class BusinessDetails
{
    public const string DEFAULT_COUNTRY = 'NL';

    public const int MAX_TAX_NUMBER_LENGTH = 20;

    #[ORM\Column(name: 'company_name', type: 'string', length: 120, nullable: true)]
    private ?string $companyName = null;

    #[ORM\Column(name: 'address', type: 'string', length: 160, nullable: true)]
    private ?string $address = null;

    #[ORM\Column(name: 'postal_code', type: 'string', length: 20, nullable: true)]
    private ?string $postalCode = null;

    #[ORM\Column(name: 'city', type: 'string', length: 80, nullable: true)]
    private ?string $city = null;

    #[ORM\Column(name: 'country', type: 'string', length: 2)]
    private string $country = self::DEFAULT_COUNTRY;

    #[ORM\Column(name: 'subdivision', type: 'string', length: 3, nullable: true)]
    private ?string $subdivision = null;

    #[ORM\Column(name: 'tax_number', type: 'string', length: self::MAX_TAX_NUMBER_LENGTH, nullable: true)]
    private ?string $taxNumber = null;

    #[ORM\Column(name: 'chamber_of_commerce_number', type: 'string', length: 20, nullable: true)]
    private ?string $chamberOfCommerceNumber = null;

    public function companyName(): ?string
    {
        return $this->companyName;
    }

    public function address(): ?string
    {
        return $this->address;
    }

    public function postalCode(): ?string
    {
        return $this->postalCode;
    }

    public function city(): ?string
    {
        return $this->city;
    }

    public function country(): string
    {
        return $this->country;
    }

    /**
     * With the ISO 3166-2 subdivision where its taxes differ per state or province.
     */
    public function jurisdiction(): TaxJurisdiction
    {
        return $this->subdivision === null
            ? TaxJurisdiction::country($this->country)
            : TaxJurisdiction::subdivision($this->country, $this->subdivision);
    }

    public function taxNumber(): ?string
    {
        return $this->taxNumber;
    }

    public function chamberOfCommerceNumber(): ?string
    {
        return $this->chamberOfCommerceNumber;
    }

    public function withAddress(?string $companyName, ?string $address, ?string $postalCode, ?string $city): self
    {
        $details = clone $this;
        $details->companyName = $companyName;
        $details->address = $address;
        $details->postalCode = $postalCode;
        $details->city = $city;

        return $details;
    }

    /**
     * Country and tax number change together: a number belongs to the state that issued it. The caller checks its
     * format.
     */
    public function withHome(TaxJurisdiction $home, ?string $taxNumber): self
    {
        if ($home->locality !== null) {
            throw new \InvalidArgumentException('A seller is established in a country or one of its subdivisions.');
        }
        if ($taxNumber !== null && ($taxNumber === '' || \strlen($taxNumber) > self::MAX_TAX_NUMBER_LENGTH)) {
            throw new \InvalidArgumentException('A tax number holds 1 to 20 characters.');
        }
        $details = clone $this;
        $details->country = $home->country;
        $details->subdivision = $home->subdivision;
        $details->taxNumber = $taxNumber;

        return $details;
    }

    public function withChamberOfCommerceNumber(?string $number): self
    {
        $details = clone $this;
        $details->chamberOfCommerceNumber = $number;

        return $details;
    }

    /**
     * To compare before and after a change.
     *
     * @return array<string, string|null>
     */
    public function values(): array
    {
        return [
            'companyName' => $this->companyName,
            'address' => $this->address,
            'postalCode' => $this->postalCode,
            'city' => $this->city,
            'country' => $this->country,
            'subdivision' => $this->subdivision,
            'taxNumber' => $this->taxNumber,
            'chamberOfCommerceNumber' => $this->chamberOfCommerceNumber,
        ];
    }
}

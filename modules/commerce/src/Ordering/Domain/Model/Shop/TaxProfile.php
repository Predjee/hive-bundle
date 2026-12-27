<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model\Shop;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Tax\Domain\Model\NonEuVatCountry;
use Yiggle\Hive\Tax\Domain\Model\SalesRegion;

/**
 * Whether the seller charges tax, to whom and where they sell unless a form says otherwise, and what decides the VAT
 * of a sale abroad.
 *
 * @internal
 */
#[ORM\Embeddable]
final class TaxProfile
{
    #[ORM\Column(name: 'charges_tax', type: 'boolean')]
    private bool $chargesTax = true;

    #[ORM\Column(name: 'check_vat_numbers', type: 'boolean', options: [
        'default' => false,
    ])]
    private bool $checkVatNumbers = false;

    #[ORM\Column(name: 'buyers', length: 30, enumType: Buyers::class, options: [
        'default' => 'consumers',
    ])]
    private Buyers $buyers = Buyers::Consumers;

    #[ORM\Column(name: 'sales_region', length: 20, enumType: SalesRegion::class, options: [
        'default' => 'home_country',
    ])]
    private SalesRegion $salesRegion = SalesRegion::HomeCountry;

    #[ORM\Column(name: 'above_eu_threshold', type: 'boolean', nullable: true)]
    private ?bool $aboveEuThreshold = null;

    /**
     * @var list<string>|null
     */
    #[ORM\Column(name: 'vat_registrations_outside_eu', type: 'json', nullable: true)]
    private ?array $vatRegistrationsOutsideEu = null;

    public function chargesTax(): bool
    {
        return $this->chargesTax;
    }

    /**
     * With VIES, before they are reverse-charged.
     */
    public function checksVatNumbers(): bool
    {
        return $this->checkVatNumbers;
    }

    /**
     * Unless a form says otherwise.
     */
    public function buyers(): Buyers
    {
        return $this->buyers;
    }

    /**
     * Unless a form says otherwise.
     */
    public function salesRegion(): SalesRegion
    {
        return $this->salesRegion;
    }

    /**
     * Above EUR 10,000 a year in goods sent and digital services to consumers in other EU countries, or registered for
     * OSS.
     */
    public function isAboveEuThreshold(): bool
    {
        return $this->aboveEuThreshold === true;
    }

    /**
     * Until then the shop counts as below it.
     */
    public function hasAnsweredEuThreshold(): bool
    {
        return $this->aboveEuThreshold !== null;
    }

    /**
     * Where the seller charges VAT to their consumers.
     *
     * @return list<string>
     */
    public function vatRegistrationsOutsideEu(): array
    {
        return $this->vatRegistrationsOutsideEu ?? [];
    }

    public function withTaxCharged(bool $chargesTax): self
    {
        $profile = clone $this;
        $profile->chargesTax = $chargesTax;

        return $profile;
    }

    public function withVatNumberCheck(bool $checkVatNumbers): self
    {
        $profile = clone $this;
        $profile->checkVatNumbers = $checkVatNumbers;

        return $profile;
    }

    public function withCustomers(Buyers $buyers, SalesRegion $salesRegion): self
    {
        $profile = clone $this;
        $profile->buyers = $buyers;
        $profile->salesRegion = $salesRegion;

        return $profile;
    }

    public function withEuThreshold(bool $aboveEuThreshold): self
    {
        $profile = clone $this;
        $profile->aboveEuThreshold = $aboveEuThreshold;

        return $profile;
    }

    /**
     * Each country once, in order.
     *
     * @param list<NonEuVatCountry> $countries
     */
    public function withVatRegistrationsOutsideEu(array $countries): self
    {
        $codes = array_values(array_unique(array_map(static fn (NonEuVatCountry $country): string => $country->value, $countries)));
        sort($codes);
        $profile = clone $this;
        $profile->vatRegistrationsOutsideEu = $codes === [] ? null : $codes;

        return $profile;
    }

    /**
     * To compare before and after a change.
     *
     * @return array<string, string|bool|null>
     */
    public function values(): array
    {
        return [
            'chargesTax' => $this->chargesTax,
            'checkVatNumbers' => $this->checkVatNumbers,
            'buyers' => $this->buyers->value,
            'salesRegion' => $this->salesRegion->value,
            'aboveEuThreshold' => $this->aboveEuThreshold,
            'vatRegistrationsOutsideEu' => $this->vatRegistrationsOutsideEu === null ? null : implode(', ', $this->vatRegistrationsOutsideEu),
        ];
    }
}

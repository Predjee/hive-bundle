<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Business;

use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Ordering\Domain\Model\Shop\BusinessDetails;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;
use Yiggle\Hive\Tax\Domain\Model\SalesRegion;

/**
 * @internal
 */
final readonly class BusinessProfile implements BusinessProfileInterface
{
    public function __construct(
        private ShopSettingsRepositoryInterface $settings,
    ) {
    }

    #[\Override]
    public function isSetUp(): bool
    {
        return $this->settings->find() !== null;
    }

    #[\Override]
    public function country(): string
    {
        return $this->settings->find()?->business()->country() ?? BusinessDetails::DEFAULT_COUNTRY;
    }

    #[\Override]
    public function address(): BusinessAddress
    {
        $business = $this->settings->find()?->business();

        return new BusinessAddress($business?->companyName(), $business?->address(), $business?->postalCode(), $business?->city(), $this->country());
    }

    #[\Override]
    public function chargesTax(): bool
    {
        return $this->settings->find()?->tax()->chargesTax() ?? true;
    }

    #[\Override]
    public function buyers(): Buyers
    {
        return $this->settings->find()?->tax()->buyers() ?? Buyers::Consumers;
    }

    #[\Override]
    public function salesRegion(): SalesRegion
    {
        return $this->settings->find()?->tax()->salesRegion() ?? SalesRegion::HomeCountry;
    }

    #[\Override]
    public function email(): ?string
    {
        $email = $this->settings->find()?->invoicing()->invoiceEmail() ?? '';

        return $email === '' ? null : $email;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Yiggle\Hive\Ordering\Application\Business\BusinessProfileInterface;
use Yiggle\Hive\Returns\Domain\Repository\ReturnSettingsRepositoryInterface;
use Yiggle\Hive\Shop\Application\Shipping\ShipmentAddresses;
use Yiggle\Hive\Shop\Application\Shipping\ShippingAddress;
use Yiggle\Hive\Shop\Application\Shipping\ShippingContact;
use Yiggle\Hive\Shop\Domain\FulfilmentNotPossible;

/**
 * Where customers send the goods.
 *
 * @internal
 */
final readonly class ReturnDestination
{
    public function __construct(
        private ReturnSettingsRepositoryInterface $settings,
        private ShipmentAddresses $addresses,
        private BusinessProfileInterface $business,
    ) {
    }

    /**
     * @throws FulfilmentNotPossible when nobody said where the shop is
     */
    public function address(): ShippingAddress
    {
        $own = $this->settings->get()->getAddress();

        return $own === null ? $this->addresses->from() : new ShippingAddress($own->name, $own->street, $own->postalCode, $own->city, $this->business->country(), new ShippingContact(null, $this->business->email()));
    }

    /**
     * @return list<string> none when nobody said where the shop is
     */
    public function lines(string $locale): array
    {
        try {
            $address = $this->address();
        } catch (FulfilmentNotPossible) {
            return [];
        }

        return array_values(array_filter([$address->name, $address->street, trim($address->postalCode . ' ' . $address->city), (string) \Locale::getDisplayRegion('-' . $address->country, $locale)], static fn (string $line): bool => $line !== ''));
    }
}

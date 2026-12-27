<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

/**
 * @api
 */
final readonly class ShippingAddress
{
    /**
     * @param string $street  with the house number
     * @param string $country ISO 3166-1 alpha-2
     */
    public function __construct(
        public string $name,
        public string $street,
        public string $postalCode,
        public string $city,
        public string $country,
        public ShippingContact $contact = new ShippingContact(),
    ) {
    }
}

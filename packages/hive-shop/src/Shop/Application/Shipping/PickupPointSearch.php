<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

/**
 * @api
 */
final readonly class PickupPointSearch
{
    /**
     * @param string $country ISO 3166-1 alpha-2
     */
    public function __construct(
        public string $country,
        public string $postalCode,
        public ?string $street = null,
        public ?string $city = null,
        public int $limit = 5,
    ) {
    }
}

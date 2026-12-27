<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Business;

/**
 * Where the seller is, as far as the business settings say.
 *
 * @api
 */
final readonly class BusinessAddress
{
    /**
     * @param string $country ISO 3166-1 alpha-2
     */
    public function __construct(
        public ?string $companyName,
        public ?string $street,
        public ?string $postalCode,
        public ?string $city,
        public string $country,
    ) {
    }
}

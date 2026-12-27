<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Connection;

/**
 * Each part is null when the form did not ask it.
 *
 * @api
 */
final readonly class OutgoingBuyer
{
    /**
     * @param string|null $country two letters, ISO 3166
     */
    public function __construct(
        public ?string $name = null,
        public ?string $email = null,
        public ?string $street = null,
        public ?string $postalCode = null,
        public ?string $city = null,
        public ?string $country = null,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tax\Application\Regime\EuVat;

/**
 * A null country means the customer buys in the seller's country.
 *
 * @internal
 */
final readonly class EuVatCustomer
{
    public function __construct(
        public ?string $country = null,
        public bool $business = false,
        public bool $validVatNumber = false,
    ) {
    }
}

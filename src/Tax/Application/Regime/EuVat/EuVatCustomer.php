<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tax\Application\Regime\EuVat;

/**
 * A null country means the customer buys in the seller's country. For goods sent it is the country they arrive in.
 *
 * @internal
 */
final readonly class EuVatCustomer
{
    /**
     * @param bool $registeredWithSeller whether the VAT number is one of the seller's own country
     */
    public function __construct(
        public ?string $country = null,
        public bool $business = false,
        public bool $validVatNumber = false,
        public bool $registeredWithSeller = false,
    ) {
    }
}

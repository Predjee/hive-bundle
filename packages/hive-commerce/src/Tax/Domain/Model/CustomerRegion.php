<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tax\Domain\Model;

/**
 * Where in the customer's country, for the regimes that tax by region.
 *
 * @api
 */
final readonly class CustomerRegion
{
    public function __construct(
        public ?string $subdivision = null,
        public ?string $postalCode = null,
    ) {
    }
}

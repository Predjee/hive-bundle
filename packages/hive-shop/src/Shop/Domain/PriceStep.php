<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * What one unit costs for who orders this many or more.
 *
 * @api
 */
final readonly class PriceStep
{
    public function __construct(
        public int $from,
        public Money $price,
    ) {
    }
}

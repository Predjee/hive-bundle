<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * Units of a line that cost less, or nothing, by a promotion.
 *
 * @api
 */
final readonly class ReducedUnits
{
    /**
     * @param Money  $price of one of them
     * @param string $name  of the promotion, such as "3 for 2"
     */
    public function __construct(
        public int $units,
        public Money $price,
        public string $name,
    ) {
    }

    public function isFree(): bool
    {
        return $this->price->minor === 0;
    }
}

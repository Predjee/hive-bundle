<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * @api
 */
final readonly class ShippedGoods
{
    /**
     * @param int   $grams of one unit, 0 when the catalogue does not know
     * @param Money $value of all units together, as the customer paid it
     */
    public function __construct(
        public string $description,
        public int $units,
        public int $grams,
        public Money $value,
        public ?string $articleNumber = null,
    ) {
    }
}

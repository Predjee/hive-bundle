<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Website;

use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * What one kilo, litre or metre of a product costs, so visitors can compare packages of different sizes.
 *
 * @api
 */
final readonly class UnitPrice
{
    /**
     * @param string $unit its symbol, such as `kg`
     */
    public function __construct(
        public Money $price,
        public string $unit,
    ) {
    }
}

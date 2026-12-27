<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Domain\PriceStep;

/**
 * What there is to say about an item for sale besides its price.
 *
 * @api
 */
final readonly class PriceContext
{
    /**
     * @param list<PriceStep> $steps what one costs for who orders more, from few units to many
     * @param Money|null      $usual what one costs everybody, or cost before a reduction
     * @param LaterUnits|null $later what the price is paid for without having it; null when it is not sold then
     */
    public function __construct(
        public array $steps = [],
        public ?Money $usual = null,
        public ?LaterUnits $later = null,
    ) {
    }
}

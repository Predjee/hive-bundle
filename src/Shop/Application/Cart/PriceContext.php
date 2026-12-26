<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Domain\PriceStep;

/**
 * What there is to say about a price besides the amount.
 *
 * @api
 */
final readonly class PriceContext
{
    /**
     * @param list<PriceStep> $steps what one costs for who orders more, from few units to many
     * @param Money|null      $usual what one costs everybody, or cost before a reduction
     */
    public function __construct(
        public array $steps = [],
        public ?Money $usual = null,
    ) {
    }
}

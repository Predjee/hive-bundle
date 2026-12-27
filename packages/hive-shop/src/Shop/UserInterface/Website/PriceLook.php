<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * Where and to whom a price is shown.
 *
 * @internal
 */
final readonly class PriceLook
{
    /**
     * @param bool         $page       on the product's own page, where the price says more
     * @param bool         $own        the price of this visitor, which is not asked again
     * @param bool         $asks       whether some visitors pay another price, so the browser asks for the visitor's own
     * @param list<string> $promotions the names of those that count
     * @param Money|null   $instead    what others pay; null for what it cost before a reduction, if any
     */
    public function __construct(
        public bool $page,
        public bool $own = false,
        public bool $asks = false,
        public array $promotions = [],
        public ?Money $instead = null,
    ) {
    }
}

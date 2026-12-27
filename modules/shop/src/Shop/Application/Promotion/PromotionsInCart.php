<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Promotion;

use Yiggle\Hive\Shop\Application\Cart\ReducedUnits;

/**
 * @internal
 */
final readonly class PromotionsInCart
{
    /**
     * @param array<string, list<ReducedUnits>> $reduced  by item id
     * @param list<string>                      $oneShort the names of those that give more for one unit more
     */
    public function __construct(
        public array $reduced = [],
        public array $oneShort = [],
    ) {
    }
}

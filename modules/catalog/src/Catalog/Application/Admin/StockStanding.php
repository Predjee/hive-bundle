<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

/**
 * @internal
 */
enum StockStanding: string
{
    /**
     * Every item of the product is counted and none is left.
     */
    case SoldOut = 'sold_out';

    /**
     * An item of the product is at or below its type's *Running low at*, also when it is sold out: what to order again.
     */
    case Low = 'low';
}

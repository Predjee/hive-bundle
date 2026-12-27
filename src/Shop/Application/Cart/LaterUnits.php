<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

/**
 * An item that is sold without having it.
 *
 * @api
 */
final readonly class LaterUnits
{
    /**
     * @param int $inStock what is there now
     * @param int $days    about how long the rest takes
     */
    public function __construct(
        public int $inStock,
        public int $days,
    ) {
    }
}

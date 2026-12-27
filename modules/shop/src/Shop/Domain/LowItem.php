<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

/**
 * A product without variants, or a variant, of which few are left.
 *
 * @api
 */
final readonly class LowItem
{
    /**
     * @param string $name as on the order
     */
    public function __construct(
        public string $itemId,
        public string $name,
        public int $left,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

use Yiggle\Hive\Shop\Domain\Model\Promotion;

/**
 * How many units of a line a promotion gives for less.
 *
 * @internal
 */
final readonly class PromotedUnits
{
    public function __construct(
        public string $itemId,
        public int $units,
        public Promotion $promotion,
    ) {
    }
}

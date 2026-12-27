<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Refund;

use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * One thing a customer paid for, as the receipt has it.
 *
 * @api
 */
final readonly class RefundableItem
{
    /**
     * @param int   $position that of its order lines
     * @param int   $left     units whose money did not go back yet
     * @param Money $paid     for all units together
     */
    public function __construct(
        public int $position,
        public string $label,
        public int $left,
        public Money $paid,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Refund;

use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * Money that went back, or is on its way.
 *
 * @api
 */
final readonly class SentBack
{
    public function __construct(
        public Money $amount,
        public bool $isBack,
    ) {
    }
}

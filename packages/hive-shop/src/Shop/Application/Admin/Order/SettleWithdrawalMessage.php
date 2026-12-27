<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Order;

/**
 * @internal
 */
final readonly class SettleWithdrawalMessage
{
    public function __construct(
        public string $orderSubmissionUuid,
    ) {
    }
}

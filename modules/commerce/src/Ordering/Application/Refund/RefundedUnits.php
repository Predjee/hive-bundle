<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Refund;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\RefundRepositoryInterface;

/**
 * @internal
 */
final readonly class RefundedUnits implements RefundedUnitsInterface
{
    public function __construct(
        private RefundRepositoryInterface $refunds,
    ) {
    }

    #[\Override]
    public function of(OrderInterface $order): array
    {
        return RefundCalculator::refundedQuantities($this->refunds->forOrder($order));
    }
}

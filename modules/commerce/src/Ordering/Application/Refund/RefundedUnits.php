<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Refund;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Ordering\Domain\Repository\RefundRepositoryInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;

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

    #[\Override]
    public function ofOrders(array $orders): array
    {
        return array_map(RefundCalculator::refundedQuantities(...), $this->refunds->forOrders($orders));
    }

    #[\Override]
    public function amountOf(OrderInterface $order): ?Money
    {
        if (! \in_array($order->getState(), [OrderState::PartiallyRefunded, OrderState::Refunded], true)) {
            return null;
        }
        $back = array_filter($this->refunds->forOrder($order), static fn (RefundInterface $refund): bool => $refund->getStatus() === RefundStatus::Refunded && ! $refund->isOfExtraPayment());

        return $back === [] ? null : new Money(array_sum(array_map(static fn (RefundInterface $refund): int => $refund->getAmountMinor(), $back)), $order->getCurrency());
    }
}

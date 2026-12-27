<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Refund;

use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundedEvent;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Ordering\Domain\Repository\RefundRepositoryInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;

/**
 * What the provider's answer does: the refund follows it, a refunded order moves to (partly) refunded and its payment
 * to refunded once nothing is left, and the refund is announced once.
 *
 * @internal
 */
final readonly class RefundSettlement
{
    public function __construct(
        private RefundRepositoryInterface $refunds,
        private EventDispatcherInterface $events,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    public function settle(RefundInterface $made, RefundStatus $status, ?string $reference): void
    {
        $refund = Refund::of($made);
        if ($refund->isOfExtraPayment()) {
            $this->settleExtraPayment($refund, $status, $reference);

            return;
        }
        $order = Order::of($refund->getOrder());
        // Read before the refund changes: reading refunds refreshes them from the database.
        $refundedBefore = $this->refundedMinor($order, $refund);
        $changed = $refund->follow($status, $reference, $this->clock->now());
        if ($changed && $status === RefundStatus::Refunded) {
            $this->orderRefunded($order, $refund, $refundedBefore);
        }
        $this->refunds->save($refund);

        if ($changed && $status === RefundStatus::Refunded) {
            $this->events->dispatch(new OrderRefundedEvent($order, $refund->creditNoteKey(), $refund));
        }
        if ($changed && $status === RefundStatus::Failed) {
            $this->logger->warning('Yiggle Hive: the payment provider did not make refund {refund}.', [
                'refund' => $refund->getId(),
            ]);
        }
    }

    private function orderRefunded(Order $order, Refund $refund, int $refundedBefore): void
    {
        $order->followRefunds($refundedBefore + $refund->getAmountMinor(), $this->clock->now());
        if ($order->getState() === OrderState::Refunded) {
            SubmissionPayment::of($refund->getPayment())->transitionTo(PaymentStatus::Refunded, $this->clock->now());
        }
    }

    private function settleExtraPayment(Refund $refund, RefundStatus $status, ?string $reference): void
    {
        $changed = $refund->follow($status, $reference, $this->clock->now());
        if ($changed && $status === RefundStatus::Refunded) {
            SubmissionPayment::of($refund->getPayment())->transitionTo(PaymentStatus::Refunded, $this->clock->now());
        }
        $this->refunds->save($refund);
        if ($changed && $status === RefundStatus::Failed) {
            $this->logger->warning('Yiggle Hive: the payment provider did not send back extra payment {payment}.', [
                'payment' => $refund->getPayment()->getId(),
            ]);
        }
    }

    private function refundedMinor(OrderInterface $order, RefundInterface $except): int
    {
        $cents = 0;
        foreach ($this->refunds->forOrder($order) as $refund) {
            if ($refund !== $except && $refund->getStatus() === RefundStatus::Refunded && ! $refund->isOfExtraPayment()) {
                $cents += $refund->getAmountMinor();
            }
        }

        return $cents;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Refund;

use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundedEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundFailedEvent;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Ordering\Domain\Repository\RefundRepositoryInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Payment\Domain\Repository\SubmissionPaymentStoreInterface;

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
        private SubmissionPaymentStoreInterface $payments,
        private EventDispatcherInterface $events,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    public function settle(RefundInterface $made, RefundStatus $status, ?string $reference): void
    {
        $refund = Refund::of($made);
        $changed = $this->payments->exclusively($refund->getOrder()->getSubmission(), fn (): bool => $this->follow($refund, $status, $reference));
        if ($changed && $status === RefundStatus::Failed) {
            $this->logger->warning('Yiggle Hive: the payment provider did not make refund {refund}.', [
                'refund' => $refund->getId(),
            ]);
            $this->events->dispatch(new OrderRefundFailedEvent($refund->getOrder(), $refund));
        }
        $this->tell($refund);
    }

    /**
     * What listeners store and that they were told go together, so one that fails is told again and one that did its work
     * is not. Sending back an extra payment changes nothing about the order, so nobody is told.
     */
    public function tell(RefundInterface $made): void
    {
        $refund = Refund::of($made);
        if (! $refund->isToBeTold()) {
            return;
        }
        $order = $refund->getOrder();
        $this->payments->exclusively($order->getSubmission(), function () use ($refund, $order): void {
            $this->refunds->forOrder($order);
            if (! $refund->isToBeTold()) {
                return;
            }
            $refund->told($this->clock->now());
            // Before anybody is told, as a listener reads the refunds again.
            $this->refunds->save($refund);
            if (! $refund->isOfExtraPayment()) {
                $this->events->dispatch(new OrderRefundedEvent($order, $refund->creditNoteKey(), $refund));
            }
        });
    }

    /**
     * Another refund of the same order may be settled at the same moment, so the sum is made of what is stored now.
     */
    private function follow(Refund $refund, RefundStatus $status, ?string $reference): bool
    {
        $order = $refund->getOrder();
        // Before the refund changes: reading refunds refreshes them from the database.
        $refundedBefore = $this->refundedMinor($order, $refund);
        $changed = $refund->follow($status, $reference, $this->clock->now());
        if ($changed && $status === RefundStatus::Refunded) {
            if (! $refund->isOfExtraPayment()) {
                $order->followRefunds($refundedBefore + $refund->getAmountMinor(), $this->clock->now());
            }
            $payment = $refund->getPayment();
            if ($payment !== null && ($refund->isOfExtraPayment() || $order->getState() === OrderState::Refunded)) {
                SubmissionPayment::of($payment)->transitionTo(PaymentStatus::Refunded, $this->clock->now());
            }
        }

        return $changed;
    }

    private function refundedMinor(Order $order, Refund $except): int
    {
        $minor = 0;
        foreach ($this->refunds->forOrder($order) as $refund) {
            if ($refund !== $except && $refund->getStatus() === RefundStatus::Refunded && ! $refund->isOfExtraPayment()) {
                $minor += $refund->getAmountMinor();
            }
        }

        return $minor;
    }
}

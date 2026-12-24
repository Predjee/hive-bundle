<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Ordering\Application\Refund\OrderRefunds;
use Yiggle\Hive\Ordering\Domain\Event\ExtraPaymentReceivedEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderPaidEvent;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;

/**
 * The order of a submission follows its payments: it is paid, receives an extra payment or records a refund.
 *
 * @internal
 */
final readonly class OrderPayments
{
    public function __construct(
        private EventDispatcherInterface $events,
        private ?OrderRepositoryInterface $orders = null,
        private ?OrderRefunds $refunds = null,
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    public function orderOf(SubmissionPayment $payment): ?OrderInterface
    {
        return $this->orders?->findBySubmission($payment->getSubmission());
    }

    /**
     * Before the submission is saved, so the submission and its order are stored together.
     *
     * @return bool whether the order became paid
     */
    public function follow(?OrderInterface $order, SubmissionPayment $payment, bool $isLatest): bool
    {
        return $order !== null && Order::of($order)->followPayment($payment, $isLatest, $this->clock->now()) && $order->getState() === OrderState::Paid;
    }

    /**
     * After the save.
     */
    public function announce(?OrderInterface $order, SubmissionPayment $payment, PaymentStatus $newStatus, bool $orderPaid): void
    {
        if ($order === null) {
            return;
        }
        if ($orderPaid) {
            $this->events->dispatch(new OrderPaidEvent($order));
        }
        if ($newStatus === PaymentStatus::Completed && ! $order->keeps($payment)) {
            $this->events->dispatch(new ExtraPaymentReceivedEvent($order, $payment));
        }
        if ($newStatus === PaymentStatus::Refunded) {
            $this->refunds?->recordProviderRefund($order, $payment);
        }
    }

    /**
     * A paid payment keeps its status while part of it is refunded at the provider.
     */
    public function followRefunds(SubmissionPayment $payment, ProviderPayment $reported): void
    {
        $order = $this->refunds === null ? null : $this->orderOf($payment);
        if ($order === null) {
            return;
        }
        if ($reported->refundedMinor > 0) {
            $this->refunds?->recordProviderRefund($order, $payment, $reported->refundedMinor);

            return;
        }
        $this->refunds?->sync($order);
    }
}

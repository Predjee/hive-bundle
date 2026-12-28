<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\OfflinePayment;

use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Ordering\Application\Order\OrderDocumentsInterface;
use Yiggle\Hive\Ordering\Domain\Event\OrderCancelledEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderPaidEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderPaymentReceivedEvent;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ordering\Domain\Model\ReceivedPayment;
use Yiggle\Hive\Ordering\Domain\Model\ReceivedPaymentKind;
use Yiggle\Hive\Ordering\Domain\Repository\OrderStoreInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * Only an order paid outside the site qualifies; the order is stored before `OrderPaidEvent`, so an invoice follows as
 * for an online payment.
 *
 * @internal
 */
final readonly class OfflinePayments
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private EventDispatcherInterface $events,
        private SiteClock $clock,
        private OrderStoreInterface $orders,
        private ?OrderDocumentsInterface $documents = null,
    ) {
    }

    /**
     * Then only an editor can say the money came in.
     */
    public function isOffline(OrderInterface $order): bool
    {
        return $order->getPaymentMethod() === OrderPaymentMethod::Offline;
    }

    public function canReceive(OrderInterface $order): bool
    {
        return $this->isOffline($order)
            && $order->getState() === OrderState::Placed
            && $order->getOpenAmount()->minor > 0
            && $order->getSubmission()->getStatus() === SubmissionStatus::Completed;
    }

    /**
     * @return AwaitedPayment|null null unless an editor can still record money for the order
     */
    public function awaited(OrderInterface $order): ?AwaitedPayment
    {
        return $this->canReceive($order) ? new AwaitedPayment($order->getOpenAmount(), $this->documents?->dueDate($order)) : null;
    }

    /**
     * @return \DateTimeImmutable|null the day the money was in; null while it is not, or when it was paid online
     */
    public function paidOn(OrderInterface $order): ?\DateTimeImmutable
    {
        $paidAt = $this->isOffline($order) ? $order->getPaidAt() : null;

        return $paidAt === null ? null : $this->clock->dayOf($paidAt);
    }

    /**
     * Only once something came in and the rest is accepted as paid.
     */
    public function canSettleDifference(OrderInterface $order): bool
    {
        return $this->canReceive($order) && Order::of($order)->offlinePayments()->all() !== [];
    }

    public function canPayBack(OrderInterface $order): bool
    {
        return $this->isOffline($order) && \in_array($order->getState(), [OrderState::Placed, OrderState::Paid], true) && $order->getOpenAmount()->minor < 0;
    }

    /**
     * Not after a refund, and not once an invoice followed from the payment; an invoice that asked for the payment
     * stays right without it.
     */
    public function canUndo(OrderInterface $order): bool
    {
        if (! $this->isOffline($order) || Order::of($order)->offlinePayments()->all() === []) {
            return false;
        }

        return $order->getState() === OrderState::Placed
            || ($order->getState() === OrderState::Paid && $this->documents?->hasInvoiceForPayment($order) !== true);
    }

    /**
     * @param int|null $amountMinor null for everything still open
     *
     * @return ReceivedPayment|null null when the order was paid already
     *
     * @throws OfflinePaymentNotPossible
     */
    public function receive(OrderInterface $order, ?int $amountMinor, \DateTimeImmutable $day): ?ReceivedPayment
    {
        $day = $this->clock->midnight($day);

        return $this->orders->exclusively(Order::of($order), fn (Order $locked): ?ReceivedPayment => $this->changeLocked(
            $locked,
            $day,
            static function (Order $order, \DateTimeImmutable $now) use ($amountMinor, $day): ?ReceivedPayment {
                if ($order->getState() === OrderState::Paid) {
                    return null;
                }
                $amount = $amountMinor ?? $order->getOpenAmount()->minor;
                if ($amount <= 0) {
                    throw OfflinePaymentNotPossible::because(OfflinePaymentNotPossible::WRONG_AMOUNT);
                }

                return $order->offlinePayments()->receive($amount, $day, $now);
            },
        ));
    }

    /**
     * @throws OfflinePaymentNotPossible
     */
    public function settleDifference(OrderInterface $order, string $reason, \DateTimeImmutable $day): ReceivedPayment
    {
        $day = $this->clock->midnight($day);
        $payment = $this->orders->exclusively(Order::of($order), fn (Order $locked): ?ReceivedPayment => $this->changeLocked(
            $locked,
            $day,
            function (Order $order, \DateTimeImmutable $now) use ($reason, $day): ReceivedPayment {
                if (! $this->canSettleDifference($order)) {
                    throw OfflinePaymentNotPossible::because(OfflinePaymentNotPossible::NOTHING_RECEIVED);
                }
                $reason = trim($reason);
                if ($reason === '' || mb_strlen($reason) > ReceivedPayment::MAX_REASON_LENGTH) {
                    throw OfflinePaymentNotPossible::because(OfflinePaymentNotPossible::NO_REASON);
                }

                return $order->offlinePayments()->settle($reason, $day, $now);
            },
        ));

        return $payment ?? throw new \LogicException('A settled difference is always recorded.');
    }

    /**
     * @throws OfflinePaymentNotPossible
     */
    public function payBack(OrderInterface $order, int $amountMinor, \DateTimeImmutable $day): ReceivedPayment
    {
        $day = $this->clock->midnight($day);

        return $this->orders->exclusively(Order::of($order), function (Order $locked) use ($amountMinor, $day): ReceivedPayment {
            if (! $this->canPayBack($locked)) {
                throw OfflinePaymentNotPossible::because(OfflinePaymentNotPossible::NOT_OVERPAID);
            }
            if ($amountMinor <= 0 || $amountMinor > -$locked->getOpenAmount()->minor) {
                throw OfflinePaymentNotPossible::because(OfflinePaymentNotPossible::WRONG_AMOUNT);
            }
            $now = $this->clock->now();
            if (! $locked->offlinePayments()->canReceiveOn($day, $now)) {
                throw OfflinePaymentNotPossible::because(OfflinePaymentNotPossible::WRONG_DAY);
            }

            $payment = $locked->offlinePayments()->payBack($amountMinor, $day, $now);
            $this->saveOrEnd($locked);

            return $payment;
        });
    }

    /**
     * @return ReceivedPayment|null the payment taken back; null when there was none
     *
     * @throws OfflinePaymentNotPossible
     */
    public function undo(OrderInterface $order): ?ReceivedPayment
    {
        return $this->orders->exclusively(Order::of($order), function (Order $locked): ?ReceivedPayment {
            if (! $this->isOffline($locked)) {
                throw OfflinePaymentNotPossible::because(OfflinePaymentNotPossible::NOT_OFFLINE);
            }
            if ($locked->offlinePayments()->all() === []) {
                return null;
            }
            if (! \in_array($locked->getState(), [OrderState::Placed, OrderState::Paid], true)) {
                throw OfflinePaymentNotPossible::because(OfflinePaymentNotPossible::NOT_OPEN);
            }
            if (! $this->canUndo($locked)) {
                throw OfflinePaymentNotPossible::because(OfflinePaymentNotPossible::INVOICED);
            }

            $payment = $locked->offlinePayments()->undoLatest();
            $this->saveOrEnd($locked);

            return $payment;
        });
    }

    /**
     * Stores the change, tells money came in and that the order is paid when it made it so.
     *
     * @param \Closure(Order, \DateTimeImmutable): ?ReceivedPayment $change
     *
     * @throws OfflinePaymentNotPossible
     */
    private function changeLocked(Order $order, \DateTimeImmutable $day, \Closure $change): ?ReceivedPayment
    {
        $wasPaid = $order->getState() === OrderState::Paid;
        $now = $this->clock->now();
        $this->assertChangeable($order, $day, $now, $wasPaid);
        $payment = $change($order, $now);
        if ($payment === null) {
            return null;
        }
        $this->submissions->save($order->getSubmission());
        $this->announce($order, $payment, $wasPaid);

        return $payment;
    }

    /**
     * A cancelled order whose money all went back ends here, so its invoice is credited.
     */
    private function saveOrEnd(Order $order): void
    {
        $ended = $order->getSubmission()->getStatus() === SubmissionStatus::Cancelled && $order->cancelUnpaid($this->clock->now());
        $this->submissions->save($order->getSubmission());
        if ($ended) {
            $this->events->dispatch(new OrderCancelledEvent($order));
        }
    }

    /**
     * An offline order takes a change once paid; before that only while open and on a day it can be received.
     */
    private function assertChangeable(Order $order, \DateTimeImmutable $day, \DateTimeImmutable $now, bool $wasPaid): void
    {
        if (! $this->isOffline($order)) {
            throw OfflinePaymentNotPossible::because(OfflinePaymentNotPossible::NOT_OFFLINE);
        }
        if ($wasPaid) {
            return;
        }
        if (! $this->canReceive($order)) {
            throw OfflinePaymentNotPossible::because(OfflinePaymentNotPossible::NOT_OPEN);
        }
        if (! $order->offlinePayments()->canReceiveOn($day, $now)) {
            throw OfflinePaymentNotPossible::because(OfflinePaymentNotPossible::WRONG_DAY);
        }
    }

    private function announce(Order $order, ReceivedPayment $payment, bool $wasPaid): void
    {
        if ($payment->getKind() === ReceivedPaymentKind::Received) {
            $this->events->dispatch(new OrderPaymentReceivedEvent($order, $payment->getId(), new Money($payment->getAmountMinor(), $order->getCurrency()), $payment->getReceivedOn()));
        }
        if (! $wasPaid && $order->getState() === OrderState::Paid) {
            $this->events->dispatch(new OrderPaidEvent($order));
        }
    }
}

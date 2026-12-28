<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

use Doctrine\Common\Collections\Collection;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * The money received by hand for one order: whether it may be paid on a day, what it leaves open and when it pays the
 * order, which moves the order's lifecycle.
 *
 * @internal
 */
final class OrderPayments
{
    /**
     * @param Collection<int, ReceivedPayment> $payments the order's own collection, which Doctrine persists
     * @param \Closure(OrderLifecycle): void $moveOrder
     */
    public function __construct(
        private readonly Order $order,
        private readonly Collection $payments,
        private OrderLifecycle $lifecycle,
        private readonly \Closure $moveOrder,
    ) {
    }

    /**
     * @return list<ReceivedPayment> in the order they were recorded
     */
    public function all(): array
    {
        $payments = array_values($this->payments->toArray());
        usort($payments, static fn (ReceivedPayment $a, ReceivedPayment $b): int => [$a->getRecordedAt(), $a->getId()] <=> [$b->getRecordedAt(), $b->getId()]);

        return $payments;
    }

    public function isEmpty(): bool
    {
        return $this->payments->isEmpty();
    }

    /**
     * Negative when the customer paid too much, as all of it is once the order is cancelled; nothing while the money received does not count.
     */
    public function openMinor(): int
    {
        if (! $this->lifecycle->countsReceivedMoney()) {
            return 0;
        }

        return ($this->isCalledOff() ? 0 : $this->order->getTotal()->minor) - array_sum(array_map(
            static fn (ReceivedPayment $payment): int => $payment->settledMinor(),
            $this->payments->toArray(),
        ));
    }

    /**
     * Not before the day the order was placed and not after today, both in the time zone of `$day`: the seller's.
     */
    public function canReceiveOn(\DateTimeImmutable $day, \DateTimeImmutable $now): bool
    {
        $date = $day->format('Y-m-d');
        $sellers = $day->getTimezone();

        return $date >= $this->order->getPlacedAt()->setTimezone($sellers)->format('Y-m-d') && $date <= $now->setTimezone($sellers)->format('Y-m-d');
    }

    /**
     * @return ReceivedPayment|null null when the order is paid already
     */
    public function receive(int $amountMinor, \DateTimeImmutable $day, \DateTimeImmutable $now): ?ReceivedPayment
    {
        if ($this->lifecycle->state() === OrderState::Paid) {
            return null;
        }
        $this->assertOpenOn($day, $now);

        return $this->paidIfSettled($this->record(new ReceivedPayment($this->order, ReceivedPaymentKind::Received, $amountMinor, $day, $now)), $day, $now);
    }

    /**
     * Closes what a short payment left open; there must be a payment to settle.
     */
    public function settle(string $reason, \DateTimeImmutable $day, \DateTimeImmutable $now): ReceivedPayment
    {
        $this->assertOpenOn($day, $now);
        if ($this->payments->isEmpty()) {
            throw new \DomainException(\sprintf('Order %s has received nothing; cancel it instead of settling all of it.', $this->order->getId()));
        }
        $difference = new ReceivedPayment($this->order, ReceivedPaymentKind::Difference, $this->openMinor(), $day, $now, $reason);

        return $this->paidIfSettled($this->record($difference), $day, $now);
    }

    /**
     * No more than was paid too much, and only from a paid order or one that was cancelled after some of the money came.
     */
    public function payBack(int $amountMinor, \DateTimeImmutable $day, \DateTimeImmutable $now): ReceivedPayment
    {
        $tooMuch = \sprintf('Order %s holds no %d paid too much.', $this->order->getId(), $amountMinor);
        if ($this->lifecycle->state() !== OrderState::Paid && ! $this->isCalledOff()) {
            throw new \DomainException($tooMuch);
        }
        if (! $this->canReceiveOn($day, $now)) {
            throw new \DomainException(\sprintf('Order %s cannot pay back on %s.', $this->order->getId(), $day->format('Y-m-d')));
        }
        if ($amountMinor > -$this->openMinor()) {
            throw new \DomainException($tooMuch);
        }

        return $this->record(new ReceivedPayment($this->order, ReceivedPaymentKind::PaidBack, $amountMinor, $day, $now));
    }

    /**
     * Only the latest, so what is left always adds up; an order paid by it is open again.
     */
    public function undoLatest(): ?ReceivedPayment
    {
        if ($this->payments->isEmpty()) {
            return null;
        }
        $state = $this->lifecycle->state();
        if (! \in_array($state, [OrderState::Placed, OrderState::Paid], true)) {
            throw new \DomainException(\sprintf('Order %s is %s; its payments cannot be taken back.', $this->order->getId(), $state->value));
        }
        $latest = $this->all()[\count($this->payments) - 1];
        $this->payments->removeElement($latest);
        if ($state === OrderState::Paid && $this->openMinor() > 0) {
            $this->moveTo($this->lifecycle->reopened());
        }

        return $latest;
    }

    private function isCalledOff(): bool
    {
        return $this->lifecycle->state() === OrderState::Placed && $this->order->getSubmission()->getStatus() === SubmissionStatus::Cancelled;
    }

    private function assertOpenOn(\DateTimeImmutable $day, \DateTimeImmutable $now): void
    {
        $id = $this->order->getId();
        if ($this->order->getPaymentMethod() !== OrderPaymentMethod::Offline) {
            throw new \DomainException(\sprintf('Order %s is paid online; only its payment provider pays it.', $id));
        }
        if ($this->lifecycle->state() !== OrderState::Placed || $this->openMinor() <= 0) {
            throw new \DomainException(\sprintf('Order %s is %s and cannot be paid.', $id, $this->lifecycle->state()->value));
        }
        if (! $this->canReceiveOn($day, $now)) {
            throw new \DomainException(\sprintf('Order %s cannot be paid on %s.', $id, $day->format('Y-m-d')));
        }
    }

    /**
     * Paid on the day the amounts reach the total. Today keeps the current time; an earlier day never puts the payment
     * before the order.
     */
    private function paidIfSettled(ReceivedPayment $payment, \DateTimeImmutable $day, \DateTimeImmutable $now): ReceivedPayment
    {
        if ($this->openMinor() <= 0) {
            $isToday = $day->format('Y-m-d') === $now->setTimezone($day->getTimezone())->format('Y-m-d');
            $this->moveTo($this->lifecycle->paid($isToday ? $now : max($this->order->getPlacedAt(), $day->setTime(0, 0)->setTimezone($now->getTimezone()))));
        }

        return $payment;
    }

    private function moveTo(OrderLifecycle $next): void
    {
        $this->lifecycle = $next;
        ($this->moveOrder)($next);
    }

    private function record(ReceivedPayment $payment): ReceivedPayment
    {
        $this->payments->add($payment);

        return $payment;
    }
}

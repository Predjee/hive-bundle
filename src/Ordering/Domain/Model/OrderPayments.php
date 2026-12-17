<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

use Doctrine\Common\Collections\Collection;

/**
 * The money received by hand for one order, and what it leaves open. The order decides whether it may be paid at all
 * and what it becomes; this ledger keeps the amounts adding up.
 *
 * @internal
 */
final readonly class OrderPayments
{
    /**
     * @param Collection<int, ReceivedPayment> $payments the order's own collection, which Doctrine persists
     */
    public function __construct(
        private Order $order,
        private Collection $payments,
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
     * Negative when the customer paid too much.
     */
    public function openOf(int $totalMinor): int
    {
        return $totalMinor - array_sum(array_map(
            static fn (ReceivedPayment $payment): int => $payment->settledMinor(),
            $this->payments->toArray(),
        ));
    }

    public function receive(int $amountMinor, \DateTimeImmutable $day, \DateTimeImmutable $now): ReceivedPayment
    {
        return $this->record(new ReceivedPayment($this->order, ReceivedPaymentKind::Received, $amountMinor, $day, $now));
    }

    /**
     * Closes what a short payment left open; there must be a payment to settle.
     */
    public function settle(int $openMinor, string $reason, \DateTimeImmutable $day, \DateTimeImmutable $now): ReceivedPayment
    {
        if ($this->payments->isEmpty()) {
            throw new \DomainException(\sprintf('Order %s has received nothing; cancel it instead of settling all of it.', $this->order->getId()));
        }

        return $this->record(new ReceivedPayment($this->order, ReceivedPaymentKind::Difference, $openMinor, $day, $now, $reason));
    }

    /**
     * No more than was paid too much.
     */
    public function payBack(int $amountMinor, int $openMinor, \DateTimeImmutable $day, \DateTimeImmutable $now): ReceivedPayment
    {
        if ($amountMinor > -$openMinor) {
            throw new \DomainException(\sprintf('Order %s holds no %d paid too much.', $this->order->getId(), $amountMinor));
        }

        return $this->record(new ReceivedPayment($this->order, ReceivedPaymentKind::PaidBack, $amountMinor, $day, $now));
    }

    /**
     * Only the latest, so what is left always adds up.
     */
    public function undoLatest(): ?ReceivedPayment
    {
        $latest = $this->all()[\count($this->payments) - 1] ?? null;
        if ($latest !== null) {
            $this->payments->removeElement($latest);
        }

        return $latest;
    }

    private function record(ReceivedPayment $payment): ReceivedPayment
    {
        $this->payments->add($payment);

        return $payment;
    }
}

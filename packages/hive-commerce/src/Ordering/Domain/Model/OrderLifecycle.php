<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;

/**
 * Where the order stands and since when, and which online payment paid it. Each transition returns the next lifecycle,
 * or null when it does not apply.
 *
 * @internal
 */
#[ORM\Embeddable]
final class OrderLifecycle
{
    #[ORM\Column(name: 'state', length: 20, enumType: OrderState::class)]
    private OrderState $state = OrderState::Placed;

    #[ORM\Column(name: 'paid_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    #[ORM\Column(name: 'cancelled_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $cancelledAt = null;

    #[ORM\Column(name: 'refunded_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $refundedAt = null;

    #[ORM\Column(name: 'charged_back_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $chargedBackAt = null;

    #[ORM\Column(name: 'paid_by_payment_id', type: 'string', length: 36, nullable: true)]
    private ?string $paidByPaymentId = null;

    #[ORM\Column(name: 'invoice_owed', type: 'boolean', options: [
        'default' => false,
    ])]
    private bool $invoiceOwed = false;

    public function state(): OrderState
    {
        return $this->state;
    }

    public function paidAt(): ?\DateTimeImmutable
    {
        return $this->paidAt;
    }

    public function cancelledAt(): ?\DateTimeImmutable
    {
        return $this->cancelledAt;
    }

    public function refundedAt(): ?\DateTimeImmutable
    {
        return $this->refundedAt;
    }

    public function chargedBackAt(): ?\DateTimeImmutable
    {
        return $this->chargedBackAt;
    }

    public function paidBy(string $paymentId): bool
    {
        return $this->paidByPaymentId !== null && $this->paidByPaymentId === $paymentId;
    }

    /**
     * Money received by hand only counts while no online payment paid the order and it is placed or paid.
     */
    public function countsReceivedMoney(): bool
    {
        return $this->paidByPaymentId === null && \in_array($this->state, [OrderState::Placed, OrderState::Paid], true);
    }

    /**
     * A completed attempt pays a placed or cancelled order whose registration stands; a chargeback of the payment that
     * paid it ends it; a failed latest attempt cancels a placed order.
     */
    public function afterPayment(PaymentStatus $status, string $paymentId, bool $latestAttempt, bool $registrationCancelled, \DateTimeImmutable $at): ?self
    {
        if ($status === PaymentStatus::ChargedBack && $this->paidBy($paymentId) && $this->state->hasBeenPaid()) {
            return $this->with(OrderState::ChargedBack, chargedBackAt: $at);
        }
        $payable = \in_array($this->state, [OrderState::Placed, OrderState::Cancelled], true) && ! $registrationCancelled;
        if ($status === PaymentStatus::Completed && $payable) {
            $next = $this->with(OrderState::Paid, paidAt: $at);
            $next->paidByPaymentId = $paymentId;

            return $next;
        }
        $failed = \in_array($status, [PaymentStatus::Failed, PaymentStatus::Expired, PaymentStatus::Cancelled], true);

        return $failed && $latestAttempt && $this->state === OrderState::Placed ? $this->cancelled($at) : null;
    }

    public function cancelled(\DateTimeImmutable $at): self
    {
        return $this->with(OrderState::Cancelled, cancelledAt: $at);
    }

    public function paid(\DateTimeImmutable $at): self
    {
        return $this->with(OrderState::Paid, paidAt: $at);
    }

    /**
     * Open again after the money that paid it was taken back.
     */
    public function reopened(): self
    {
        $next = $this->with(OrderState::Placed);
        $next->paidAt = null;

        return $next;
    }

    /**
     * Partly or fully refunded once the refunds reach the total; null when that changes nothing.
     */
    public function afterRefunds(int $refundedMinor, int $totalMinor, \DateTimeImmutable $at): ?self
    {
        if (! \in_array($this->state, [OrderState::Paid, OrderState::PartiallyRefunded], true) || $refundedMinor <= 0) {
            return null;
        }
        $state = $refundedMinor >= $totalMinor ? OrderState::Refunded : OrderState::PartiallyRefunded;

        return $state === $this->state ? null : $this->with($state, refundedAt: $at);
    }

    /**
     * Owed even while it cannot be issued yet.
     */
    public function owesInvoice(): bool
    {
        return $this->invoiceOwed;
    }

    /**
     * Only a placed or paid order is owed an invoice; null when it was owed one already.
     */
    public function invoiceOwedFor(string $orderId): ?self
    {
        if ($this->state !== OrderState::Placed && ! $this->state->hasBeenPaid()) {
            throw new \DomainException(\sprintf('Order %s is %s and is owed no invoice.', $orderId, $this->state->value));
        }
        if ($this->invoiceOwed) {
            return null;
        }
        $next = clone $this;
        $next->invoiceOwed = true;

        return $next;
    }

    private function with(
        OrderState $state,
        ?\DateTimeImmutable $paidAt = null,
        ?\DateTimeImmutable $cancelledAt = null,
        ?\DateTimeImmutable $refundedAt = null,
        ?\DateTimeImmutable $chargedBackAt = null,
    ): self {
        $next = clone $this;
        $next->state = $state;
        $next->paidAt = $paidAt ?? $this->paidAt;
        $next->cancelledAt = $cancelledAt ?? $this->cancelledAt;
        $next->refundedAt = $refundedAt ?? $this->refundedAt;
        $next->chargedBackAt = $chargedBackAt ?? $this->chargedBackAt;

        return $next;
    }
}

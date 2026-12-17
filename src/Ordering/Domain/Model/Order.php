<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPaymentInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;
use Yiggle\Hive\Tax\Domain\Model\CustomerTaxProfile;

/**
 * Stored once and never recalculated. The order follows the payment; the submission's own status stays independent.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_orders')]
final class Order implements OrderInterface
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(name: 'currency', type: 'string', length: 3)]
    private string $currency;

    #[ORM\Column(name: 'total_cents', type: 'integer')]
    private int $totalMinor = 0;

    #[ORM\Embedded(class: OrderLifecycle::class, columnPrefix: false)]
    private OrderLifecycle $lifecycle;

    #[ORM\Column(name: 'invoice_owed', type: 'boolean', options: [
        'default' => false,
    ])]
    private bool $invoiceOwed = false;

    /**
     * @var Collection<int, OrderLine>
     */
    #[ORM\OneToMany(targetEntity: OrderLine::class, mappedBy: 'order', cascade: ['persist'])]
    #[ORM\OrderBy([
        'position' => 'ASC',
        'id' => 'ASC',
    ])]
    private Collection $lines;

    /**
     * @var Collection<int, ReceivedPayment>
     */
    #[ORM\OneToMany(targetEntity: ReceivedPayment::class, mappedBy: 'order', cascade: ['persist'], orphanRemoval: true)]
    private Collection $receivedPayments;

    /**
     * @param non-empty-list<OrderLine> $lines
     *
     * @internal orders are placed by the bundle together with their submission
     */
    public function __construct(
        #[ORM\OneToOne(targetEntity: Submission::class)]
        #[ORM\JoinColumn(name: 'submission_uuid', referencedColumnName: 'uuid', unique: true, nullable: false, onDelete: 'CASCADE')]
        private Submission $submission,
        string $currency,
        array $lines,
        #[ORM\Column(name: 'placed_at', type: 'datetime_immutable')]
        private \DateTimeImmutable $placedAt,
        ?string $id = null,
        #[ORM\Embedded(class: CustomerTaxProfile::class, columnPrefix: 'customer_')]
        private CustomerTaxProfile $customer = new CustomerTaxProfile(),
        #[ORM\Embedded(class: BillingDetails::class, columnPrefix: 'billing_')]
        private BillingDetails $billing = new BillingDetails(),
        #[ORM\Column(name: 'payment_method', length: 20, enumType: OrderPaymentMethod::class, options: [
            'default' => 'online',
        ])]
        private OrderPaymentMethod $paymentMethod = OrderPaymentMethod::Online,
    ) {
        $this->id = $id ?? Uuid::v7()->toRfc4122();
        $this->currency = new Money(0, $currency)->currency;
        $this->lines = new ArrayCollection();
        $this->receivedPayments = new ArrayCollection();
        $this->lifecycle = new OrderLifecycle();
        foreach ($lines as $line) {
            $line->attachTo($this);
            $this->lines->add($line);
            $this->totalMinor += $line->getGrossMinor();
        }
        if ($this->totalMinor < 0) {
            throw new \InvalidArgumentException('An order total cannot be negative.');
        }
    }

    /**
     * Only the bundle implements the interface.
     */
    public static function of(OrderInterface $order): self
    {
        return $order instanceof self ? $order : throw new \LogicException(\sprintf('Expected a %s, got %s.', self::class, $order::class));
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getSubmission(): SubmissionInterface
    {
        return $this->submission;
    }

    public function getCustomer(): CustomerTaxProfile
    {
        return $this->customer;
    }

    public function getBilling(): BillingDetails
    {
        return $this->billing;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getTotal(): Money
    {
        return new Money($this->totalMinor, $this->currency);
    }

    public function getState(): OrderState
    {
        return $this->lifecycle->state();
    }

    public function getPaymentMethod(): OrderPaymentMethod
    {
        return $this->paymentMethod;
    }

    public function getPlacedAt(): \DateTimeImmutable
    {
        return $this->placedAt;
    }

    public function getPaidAt(): ?\DateTimeImmutable
    {
        return $this->lifecycle->paidAt();
    }

    public function getCancelledAt(): ?\DateTimeImmutable
    {
        return $this->lifecycle->cancelledAt();
    }

    public function getRefundedAt(): ?\DateTimeImmutable
    {
        return $this->lifecycle->refundedAt();
    }

    public function getChargedBackAt(): ?\DateTimeImmutable
    {
        return $this->lifecycle->chargedBackAt();
    }

    /**
     * @return list<OrderLine> in receipt order
     */
    public function getLines(): array
    {
        return array_values($this->lines->toArray());
    }

    /**
     * Owed even while it cannot be issued yet.
     */
    public function owesInvoice(): bool
    {
        return $this->invoiceOwed;
    }

    /**
     * @return bool whether this changed the order
     * @internal driven by the bundle's invoicing
     */
    public function oweInvoice(): bool
    {
        if ($this->getState() !== OrderState::Placed && ! $this->getState()->hasBeenPaid()) {
            throw new \DomainException(\sprintf('Order %s is %s and is owed no invoice.', $this->id, $this->getState()->value));
        }
        if ($this->invoiceOwed) {
            return false;
        }
        $this->invoiceOwed = true;

        return true;
    }

    public function keeps(SubmissionPaymentInterface $payment): bool
    {
        return $this->lifecycle->paidBy($payment->getId());
    }

    /**
     * A completed attempt pays the order, also after an earlier attempt cancelled it. It does not pay an order that is
     * paid already or whose registration was cancelled: that money is extra. A failed, expired or cancelled latest
     * attempt cancels an unpaid order. A chargeback of the kept payment ends the order, also a refunded one.
     *
     * @return bool whether the state changed
     * @internal driven by the bundle's payment processing
     */
    public function followPayment(SubmissionPaymentInterface $payment, bool $latestAttempt, \DateTimeImmutable $at): bool
    {
        $registrationCancelled = $this->submission->getStatus() === SubmissionStatus::Cancelled;

        return $this->moveTo($this->lifecycle->afterPayment($payment->getStatus(), $payment->getId(), $latestAttempt, $registrationCancelled, $at));
    }

    /**
     * Not before the day the order was placed and not after today.
     */
    public function canReceivePaymentOn(\DateTimeImmutable $day, \DateTimeImmutable $now): bool
    {
        $date = $day->format('Y-m-d');

        return $date >= $this->placedAt->format('Y-m-d') && $date <= $now->format('Y-m-d');
    }

    /**
     * Each amount counts towards the total; the order is paid on the day the amounts reach it. Today keeps the current
     * time; an earlier day never puts the payment before the order.
     *
     * @return ReceivedPayment|null null when the order is paid already
     * @internal driven by the bundle's offline payments
     */
    public function receivePayment(int $amountMinor, \DateTimeImmutable $day, \DateTimeImmutable $now): ?ReceivedPayment
    {
        if ($this->getState() === OrderState::Paid) {
            return null;
        }
        $this->assertOpenOn($day, $now);

        return $this->paidIfSettled($this->payments()->receive($amountMinor, $day, $now), $day, $now);
    }

    /**
     * Closes what a short payment left open, so the order counts as paid.
     *
     * @internal driven by the bundle's offline payments
     */
    public function settleDifference(string $reason, \DateTimeImmutable $day, \DateTimeImmutable $now): ReceivedPayment
    {
        $this->assertOpenOn($day, $now);

        return $this->paidIfSettled($this->payments()->settle($this->openMinor(), $reason, $day, $now), $day, $now);
    }

    /**
     * @internal driven by the bundle's offline payments
     */
    public function payBack(int $amountMinor, \DateTimeImmutable $day, \DateTimeImmutable $now): ReceivedPayment
    {
        if ($this->getState() !== OrderState::Paid) {
            throw new \DomainException(\sprintf('Order %s holds no %d paid too much.', $this->id, $amountMinor));
        }
        if (! $this->canReceivePaymentOn($day, $now)) {
            throw new \DomainException(\sprintf('Order %s cannot pay back on %s.', $this->id, $day->format('Y-m-d')));
        }

        return $this->payments()->payBack($amountMinor, $this->openMinor(), $day, $now);
    }

    /**
     * Nothing is owed any more. Money already received stays with the order and is settled by refunding it.
     *
     * @return bool whether the order was cancelled; false when it was paid, received money or was cancelled already
     * @internal driven by the bundle when its submission is cancelled
     */
    public function cancelUnpaid(\DateTimeImmutable $at): bool
    {
        if ($this->getState() !== OrderState::Placed || ! $this->payments()->isEmpty()) {
            return false;
        }

        return $this->moveTo($this->lifecycle->cancelled($at));
    }

    /**
     * Only the latest, so what is left always adds up; an order paid by it is open again.
     *
     * @return ReceivedPayment|null the payment taken back; null when there is none
     * @internal driven by the bundle's offline payments
     */
    public function undoLatestReceivedPayment(): ?ReceivedPayment
    {
        if ($this->payments()->isEmpty()) {
            return null;
        }
        if (! \in_array($this->getState(), [OrderState::Placed, OrderState::Paid], true)) {
            throw new \DomainException(\sprintf('Order %s is %s; its payments cannot be taken back.', $this->id, $this->getState()->value));
        }

        $latest = $this->payments()->undoLatest();
        if ($this->getState() === OrderState::Paid && $this->openMinor() > 0) {
            $this->lifecycle = $this->lifecycle->reopened();
        }

        return $latest;
    }

    /**
     * @return list<ReceivedPayment> in the order they were recorded
     */
    public function getReceivedPayments(): array
    {
        return $this->payments()->all();
    }

    #[\Override]
    public function getOpenAmount(): Money
    {
        return new Money($this->openMinor(), $this->currency);
    }

    /**
     * Negative when the customer paid too much.
     */
    private function openMinor(): int
    {
        return $this->lifecycle->countsReceivedMoney() ? $this->payments()->openOf($this->totalMinor) : 0;
    }

    private function assertOpenOn(\DateTimeImmutable $day, \DateTimeImmutable $now): void
    {
        if ($this->paymentMethod !== OrderPaymentMethod::Offline) {
            throw new \DomainException(\sprintf('Order %s is paid online; only its payment provider pays it.', $this->id));
        }
        if ($this->getState() !== OrderState::Placed || $this->openMinor() <= 0) {
            throw new \DomainException(\sprintf('Order %s is %s and cannot be paid.', $this->id, $this->getState()->value));
        }
        if (! $this->canReceivePaymentOn($day, $now)) {
            throw new \DomainException(\sprintf('Order %s cannot be paid on %s.', $this->id, $day->format('Y-m-d')));
        }
    }

    private function payments(): OrderPayments
    {
        return new OrderPayments($this, $this->receivedPayments);
    }

    /**
     * Paid on the day the amounts reach the total.
     */
    private function paidIfSettled(ReceivedPayment $payment, \DateTimeImmutable $day, \DateTimeImmutable $now): ReceivedPayment
    {
        if ($this->openMinor() <= 0) {
            $this->lifecycle = $this->lifecycle->paid($day->format('Y-m-d') === $now->format('Y-m-d') ? $now : max($this->placedAt, $day->setTime(0, 0)));
        }

        return $payment;
    }

    /**
     * @return bool whether the state changed
     * @internal driven by the bundle's refund service
     */
    public function followRefunds(int $refundedMinor, \DateTimeImmutable $at): bool
    {
        return $this->moveTo($this->lifecycle->afterRefunds($refundedMinor, $this->totalMinor, $at));
    }

    private function moveTo(?OrderLifecycle $next): bool
    {
        if ($next === null) {
            return false;
        }
        $this->lifecycle = $next;

        return true;
    }
}

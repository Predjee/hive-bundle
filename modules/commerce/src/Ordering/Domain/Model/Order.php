<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPaymentInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;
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

    #[ORM\Column(name: 'total_cents', type: 'bigint')]
    private int $totalMinor = 0;

    #[ORM\Embedded(class: OrderLifecycle::class, columnPrefix: false)]
    private OrderLifecycle $lifecycle;

    #[ORM\Embedded(class: CustomerTaxProfile::class, columnPrefix: 'customer_')]
    private CustomerTaxProfile $customer;

    #[ORM\Embedded(class: BillingDetails::class, columnPrefix: 'billing_')]
    private BillingDetails $billing;

    #[ORM\Embedded(class: DeliveryAddress::class, columnPrefix: 'delivery_')]
    private DeliveryAddress $delivery;

    #[ORM\Column(name: 'payment_method', length: 20, enumType: OrderPaymentMethod::class, options: [
        'default' => 'online',
    ])]
    private OrderPaymentMethod $paymentMethod;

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
        #[ORM\OneToOne(targetEntity: SubmissionInterface::class)]
        #[ORM\JoinColumn(name: 'submission_uuid', referencedColumnName: 'uuid', unique: true, nullable: false, onDelete: 'CASCADE')]
        private SubmissionInterface $submission,
        string $currency,
        array $lines,
        #[ORM\Column(name: 'placed_at', type: 'datetime_immutable')]
        private \DateTimeImmutable $placedAt,
        OrderBuyer $buyer = new OrderBuyer(),
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->customer = $buyer->customer;
        $this->billing = $buyer->billing;
        $this->delivery = $buyer->delivery;
        $this->paymentMethod = $buyer->paymentMethod;
        $this->currency = new Money(0, $currency)->currency;
        $this->lines = new ArrayCollection();
        $this->receivedPayments = new ArrayCollection();
        $this->lifecycle = new OrderLifecycle();
        array_walk($lines, $this->addLine(...));
        $this->totalMinor >= 0 || throw new \InvalidArgumentException('An order total cannot be negative.');
    }

    private function addLine(OrderLine $line): void
    {
        $line->attachTo($this);
        $this->lines->add($line);
        $this->totalMinor += $line->getGrossMinor();
    }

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

    #[\Override]
    public function getBilling(): BillingDetails
    {
        return $this->billing;
    }

    #[\Override]
    public function getDeliveryAddress(): ?DeliveryAddress
    {
        return $this->delivery->isEmpty() ? null : $this->delivery;
    }

    public function deliverTo(DeliveryAddress $address): void
    {
        $this->delivery = $address;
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

    public function owesInvoice(): bool
    {
        return $this->lifecycle->owesInvoice();
    }

    /**
     * @return bool whether this changed the order
     * @internal driven by the bundle's invoicing
     */
    public function oweInvoice(): bool
    {
        return $this->moveTo($this->lifecycle->invoiceOwedFor($this->id));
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
        return $this->moveTo($this->lifecycle->afterPayment($payment->getStatus(), $payment->getId(), $latestAttempt, $this->submission->getStatus() === SubmissionStatus::Cancelled, $at));
    }

    /**
     * Nothing is owed any more. Money already received stays with the order until it was paid back.
     *
     * @return bool whether the order was cancelled; false when it was paid, received money or was cancelled already
     * @internal driven by the bundle when its submission is cancelled
     */
    public function cancelUnpaid(\DateTimeImmutable $at): bool
    {
        return $this->getState() === OrderState::Placed
            && ($this->offlinePayments()->isEmpty() || ($this->submission->getStatus() === SubmissionStatus::Cancelled && $this->offlinePayments()->openMinor() >= 0))
            && $this->moveTo($this->lifecycle->cancelled($at));
    }

    /**
     * The money received by hand; a change to it may pay or reopen the order.
     *
     * @internal driven by the bundle's offline payments
     */
    public function offlinePayments(): OrderPayments
    {
        return new OrderPayments($this, $this->receivedPayments, $this->lifecycle, function (OrderLifecycle $next): void {
            $this->lifecycle = $next;
        });
    }

    #[\Override]
    public function getOpenAmount(): Money
    {
        return new Money($this->offlinePayments()->openMinor(), $this->currency);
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
        $this->lifecycle = $next ?? $this->lifecycle;

        return $next !== null;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * A retry is a new row; refunds update the row.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_submission_payment')]
#[ORM\UniqueConstraint(name: 'hive_submission_payment_reference', columns: ['provider', 'provider_reference'])]
final class SubmissionPayment implements SubmissionPaymentInterface
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(name: 'currency', type: 'string', length: 3)]
    private string $currency;

    #[ORM\Column(name: 'provider_reference', type: 'string', length: 255, nullable: true)]
    private ?string $providerReference = null;

    #[ORM\Column(name: 'status', length: 20, enumType: PaymentStatus::class)]
    private PaymentStatus $status = PaymentStatus::Open;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'started_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $startedAt = null;

    #[ORM\Column(name: 'paid_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    #[ORM\Column(name: 'refunded_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $refundedAt = null;

    #[ORM\Column(name: 'charged_back_cents', type: 'bigint', options: [
        'default' => 0,
    ])]
    private int $chargedBackMinor = 0;

    #[ORM\Column(name: 'charged_back_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $chargedBackAt = null;

    #[ORM\Column(name: 'checkout_url', type: 'text', nullable: true)]
    private ?string $checkoutUrl = null;

    /**
     * @var array<string, mixed>|null
     */
    #[ORM\Column(name: 'follow_up', type: 'json', nullable: true)]
    private ?array $followUp = null;

    /**
     * When Hive last came back to it by itself.
     */
    #[ORM\Column(name: 'checked_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $checkedAt = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: SubmissionInterface::class)]
        #[ORM\JoinColumn(name: 'submission_uuid', referencedColumnName: 'uuid', nullable: false, onDelete: 'CASCADE')]
        private SubmissionInterface $submission,
        #[ORM\Column(name: 'amount_cents', type: 'bigint')]
        private int $amountMinor,
        string $currency,
        #[ORM\Column(name: 'provider', type: 'string', length: 50)]
        private string $provider,
        ?string $id = null
    ) {
        $this->id = $id ?? Uuid::v7()->toRfc4122();
        $this->currency = strtoupper($currency);
        $this->createdAt = new \DateTimeImmutable();
    }

    /**
     * Only the bundle implements the interface.
     */
    public static function of(SubmissionPaymentInterface $submissionPayment): self
    {
        return $submissionPayment instanceof self ? $submissionPayment : throw new \LogicException(\sprintf('Expected a %s, got %s.', self::class, $submissionPayment::class));
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getSubmission(): SubmissionInterface
    {
        return $this->submission;
    }

    public function getAmountMinor(): int
    {
        return $this->amountMinor;
    }

    public function getAmount(): Money
    {
        return new Money($this->amountMinor, $this->currency);
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getProvider(): string
    {
        return $this->provider;
    }

    public function getProviderReference(): ?string
    {
        return $this->providerReference;
    }

    public function recordCheckout(string $providerReference, ?string $checkoutUrl = null): static
    {
        $this->providerReference = $providerReference;
        $this->checkoutUrl = $checkoutUrl;

        return $this;
    }

    public function getCheckoutUrl(): ?string
    {
        return $this->checkoutUrl;
    }

    /**
     * The same customer who pays the same with the same provider goes on with this attempt.
     */
    public function isUnderway(Money $due, string $provider, \DateTimeImmutable $since): bool
    {
        return $this->status === PaymentStatus::Open && $this->provider === $provider
            && $this->getAmount()->equals($due) && $this->startedAt !== null && $this->startedAt >= $since;
    }

    public function getFollowUp(): ?PaymentFollowUp
    {
        return $this->followUp === null ? null : PaymentFollowUp::fromArray($this->followUp);
    }

    public function followUpWith(?PaymentFollowUp $followUp): void
    {
        $this->followUp = $followUp?->toArray();
    }

    public function getStatus(): PaymentStatus
    {
        return $this->status;
    }

    /**
     * Stamps the paid, refunded and charged-back moments.
     *
     * @return bool whether the status changed
     */
    public function transitionTo(PaymentStatus $status, ?\DateTimeImmutable $at = null): bool
    {
        if ($status === $this->status || ! $this->status->canTransitionTo($status)) {
            return false;
        }

        $at ??= new \DateTimeImmutable();
        $this->status = $status;
        if ($status === PaymentStatus::Completed) {
            $this->paidAt ??= $at;
        }
        if ($status === PaymentStatus::Refunded) {
            $this->refundedAt ??= $at;
        }
        if ($status === PaymentStatus::ChargedBack) {
            $this->chargedBackAt ??= $at;
        }

        return true;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getStartedAt(): ?\DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function markStarted(?\DateTimeImmutable $at = null): static
    {
        $this->startedAt = $at ?? new \DateTimeImmutable();

        return $this;
    }

    public function getPaidAt(): ?\DateTimeImmutable
    {
        return $this->paidAt;
    }

    public function getRefundedAt(): ?\DateTimeImmutable
    {
        return $this->refundedAt;
    }

    public function getChargedBackMinor(): int
    {
        return $this->chargedBackMinor;
    }

    public function getChargedBackAt(): ?\DateTimeImmutable
    {
        return $this->chargedBackAt;
    }

    /**
     * The amount only grows, as the provider reports it in total.
     *
     * @return bool whether the payment changed
     */
    public function recordChargeback(int $chargedBackMinor, \DateTimeImmutable $at): bool
    {
        if ($chargedBackMinor <= $this->chargedBackMinor) {
            return false;
        }
        if (! \in_array($this->status, [PaymentStatus::Completed, PaymentStatus::Refunded, PaymentStatus::ChargedBack], true)) {
            throw new \LogicException('Only a paid payment can be charged back.');
        }
        $this->chargedBackMinor = min($chargedBackMinor, $this->amountMinor);
        $this->transitionTo(PaymentStatus::ChargedBack, $at);

        return true;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * Where a submission stands: its status, when it was completed and since when its places are held for a payment.
 *
 * @internal
 */
#[ORM\Embeddable]
final class SubmissionProgress
{
    public function __construct(
        #[ORM\Column(name: 'status', length: 20, enumType: SubmissionStatus::class)]
        private SubmissionStatus $status = SubmissionStatus::Submitted,
        #[ORM\Column(name: 'completed_at', type: 'datetime_immutable', nullable: true)]
        private ?\DateTimeImmutable $completedAt = null,
        #[ORM\Column(name: 'hold_started_at', type: 'datetime_immutable', nullable: true)]
        private ?\DateTimeImmutable $holdStartedAt = null,
    ) {
    }

    public function status(): SubmissionStatus
    {
        return $this->status;
    }

    public function completedAt(): ?\DateTimeImmutable
    {
        return $this->completedAt;
    }

    public function holdStartedAt(): ?\DateTimeImmutable
    {
        return $this->holdStartedAt;
    }

    public function awaitingPayment(): self
    {
        return $this->to(SubmissionStatus::AwaitingPayment);
    }

    /**
     * Completed once; completing it again after a payment keeps the first moment.
     */
    public function completed(\DateTimeImmutable $at): self
    {
        return new self($this->to(SubmissionStatus::Completed)->status, $this->completedAt ?? $at, $this->holdStartedAt);
    }

    public function cancelled(): self
    {
        if (! $this->status->canBeCancelled()) {
            throw new \DomainException('The submission is already cancelled.');
        }

        return $this->to(SubmissionStatus::Cancelled);
    }

    public function holdStarted(\DateTimeImmutable $at): self
    {
        return new self($this->status, $this->completedAt, $at);
    }

    /**
     * The answers, price and return link of a completed or cancelled submission do not change.
     */
    public function assertOpen(): void
    {
        if ($this->status->isFinal()) {
            throw new \DomainException('The answers of a completed or cancelled submission do not change.');
        }
    }

    private function to(SubmissionStatus $status): self
    {
        if (! $this->status->canTransitionTo($status)) {
            throw new \DomainException(\sprintf('A %s submission cannot become %s.', $this->status->value, $status->value));
        }

        return new self($status, $this->completedAt, $this->holdStartedAt);
    }
}

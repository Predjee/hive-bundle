<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Payment;

use Yiggle\Hive\Payment\Application\Export\LatestPaymentStatusesInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentLeftOpen;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPaymentInterface;
use Yiggle\Hive\Payment\Domain\Repository\SubmissionPaymentStoreInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

final class InMemorySubmissionPayments implements SubmissionPaymentStoreInterface, LatestPaymentStatusesInterface
{
    /**
     * What another request does just before this one gets the lock.
     */
    public ?\Closure $meanwhile = null;

    /**
     * @var list<string>
     */
    public array $checked = [];

    /**
     * @var list<SubmissionPaymentInterface>
     */
    private array $payments = [];

    public static function with(SubmissionPayment ...$payments): self
    {
        $repository = new self();
        foreach ($payments as $payment) {
            $repository->add($payment);
        }

        return $repository;
    }

    #[\Override]
    public function add(SubmissionPayment $payment): void
    {
        if (! \in_array($payment, $this->payments, true)) {
            $this->payments[] = $payment;
        }
    }

    #[\Override]
    public function save(SubmissionPayment $payment): void
    {
    }

    #[\Override]
    public function paymentsOf(SubmissionInterface $submission): array
    {
        return array_values(array_filter($this->payments, static fn (SubmissionPaymentInterface $payment): bool => $payment->getSubmission() === $submission));
    }

    #[\Override]
    public function latestOf(SubmissionInterface $submission): ?SubmissionPaymentInterface
    {
        $payments = $this->paymentsOf($submission);

        return $payments === [] ? null : $payments[array_key_last($payments)];
    }

    #[\Override]
    public function latestStatusesOf(array $submissionUuids): array
    {
        $latest = [];
        foreach ($this->payments as $payment) {
            $uuid = $payment->getSubmission()->getUuid();
            if (\in_array($uuid, $submissionUuids, true)) {
                $latest[$uuid] = $payment->getStatus();
            }
        }

        return $latest;
    }

    #[\Override]
    public function findByProviderReference(string $provider, string $providerReference): ?SubmissionPaymentInterface
    {
        return array_find($this->payments, static fn (SubmissionPaymentInterface $payment): bool => $payment->getProvider() === $provider && $payment->getProviderReference() === $providerReference);
    }

    #[\Override]
    public function exclusively(SubmissionInterface $submission, \Closure $do): mixed
    {
        $meanwhile = $this->meanwhile;
        $this->meanwhile = null;
        if ($meanwhile !== null) {
            $meanwhile();
        }

        return $do();
    }

    #[\Override]
    public function leftOpen(\DateTimeImmutable $createdAfter, \DateTimeImmutable $createdBefore): array
    {
        return array_map(static fn (SubmissionPaymentInterface $payment): PaymentLeftOpen => new PaymentLeftOpen($payment->getId(), $payment->getCreatedAt(), null), $this->payments);
    }

    #[\Override]
    public function checked(array $ids, \DateTimeImmutable $at): void
    {
        $this->checked = $ids;
    }

    #[\Override]
    public function get(string $id): ?SubmissionPayment
    {
        $found = array_find($this->payments, static fn (SubmissionPaymentInterface $payment): bool => $payment->getId() === $id);

        return $found === null ? null : SubmissionPayment::of($found);
    }

    #[\Override]
    public function reread(SubmissionPayment $payment): void
    {
    }

    #[\Override]
    public function countOpen(\DateTimeImmutable $createdAfter, \DateTimeImmutable $createdBefore): int
    {
        return \count(array_filter($this->payments, static fn (SubmissionPaymentInterface $payment): bool => \in_array($payment->getStatus(), [PaymentStatus::Open, PaymentStatus::Pending], true)
            && $payment->getProviderReference() !== null
            && $payment->getCreatedAt() >= $createdAfter
            && $payment->getCreatedAt() < $createdBefore));
    }
}

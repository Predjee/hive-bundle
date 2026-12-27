<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Payment\Domain\Repository\SubmissionPaymentStoreInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * Money that went back at the provider, by a refund or a chargeback, is recorded too.
 *
 * @internal
 */
final readonly class PaymentStatusProcessor implements PaymentNewsInterface
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private PaymentProviderRegistryInterface $registry,
        private SubmissionPaymentStoreInterface $payments,
        private PaymentStatusChange $change,
        private OrderPayments $orders,
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    #[\Override]
    public function about(string $provider, string $transactionId): void
    {
        $this->processByTransactionId($provider, $transactionId);
    }

    /**
     * A failed, expired or cancelled latest attempt leaves the submission awaiting payment, so the customer can retry.
     *
     * @return PaymentStatus|null the payment status, or null for an unknown reference
     */
    public function processByTransactionId(string $providerAlias, string $transactionId): ?PaymentStatus
    {
        $payment = $this->find($providerAlias, $transactionId);
        if ($payment === null) {
            return null;
        }
        $reported = $this->registry->get($providerAlias)->fetchPayment($transactionId);
        $newStatus = $reported->effectiveStatus();
        $oldStatus = $payment->getStatus();

        if ($newStatus === $oldStatus || ! $oldStatus->canTransitionTo($newStatus)) {
            // The provider also calls the webhook when money of a paid payment goes back.
            $this->followMoney($payment, $reported);

            return $oldStatus;
        }
        // The webhook and the customer's return often arrive together; only the request that claims the change
        // completes the submission, so follow-ups (discount use, webhooks, mails) run once.
        if (! $this->payments->claimTransition($payment, $oldStatus, $newStatus)) {
            return $newStatus;
        }
        $payment->transitionTo($newStatus, $this->clock->now());
        $this->change->apply($payment, $oldStatus, $newStatus, $reported);

        return $newStatus;
    }

    /**
     * @return PaymentStatus|null the latest payment's status, or null when the submission has no payment
     */
    public function processBySubmissionUuid(string $uuid): ?PaymentStatus
    {
        $submission = $this->submissions->findByUuid($uuid);
        $payment = $submission === null ? null : $this->payments->latestOf($submission);
        if ($payment === null) {
            return null;
        }

        $transactionId = $payment->getProviderReference();
        if (! $transactionId) {
            return $payment->getStatus();
        }

        return $this->processByTransactionId($payment->getProvider(), $transactionId);
    }

    /**
     * @throws PaymentProviderMismatch when another provider reports the payment
     */
    private function find(string $providerAlias, string $transactionId): ?SubmissionPayment
    {
        $found = $transactionId === '' ? null : $this->payments->findByProviderReference($transactionId);
        if ($found === null) {
            return null;
        }
        $payment = SubmissionPayment::of($found);
        if ($payment->getProvider() !== $providerAlias) {
            throw new PaymentProviderMismatch('The webhook provider does not match the payment provider.');
        }

        return $payment;
    }

    /**
     * A paid payment keeps its status while part of it is refunded, and a charged-back one while the bank takes more.
     */
    private function followMoney(SubmissionPayment $payment, ProviderPayment $reported): void
    {
        $status = $payment->getStatus();
        if ($status === PaymentStatus::ChargedBack) {
            if ($payment->recordChargeback($reported->chargedBackMinor, $this->clock->now())) {
                $this->submissions->save($payment->getSubmission());
            }

            return;
        }
        if ($status === PaymentStatus::Completed) {
            $this->orders->followRefunds($payment, $reported);
        }
    }
}

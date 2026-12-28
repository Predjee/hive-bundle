<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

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
        private PaymentFollowUps $followUps,
        private OrderPayments $orders,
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
        $found = $transactionId === '' ? null : $this->payments->findByProviderReference($providerAlias, $transactionId);

        return $found === null ? null : $this->process(SubmissionPayment::of($found));
    }

    /**
     * @return PaymentStatus|null the latest payment's status, or null when the submission has no payment
     */
    public function processBySubmissionUuid(string $uuid): ?PaymentStatus
    {
        $submission = $this->submissions->findByUuid($uuid);
        $payment = $submission === null ? null : $this->payments->latestOf($submission);

        return $payment === null ? null : $this->process(SubmissionPayment::of($payment));
    }

    /**
     * Safe to repeat: finishes what an interruption left undone, and follows what the provider says now.
     */
    public function process(SubmissionPayment $payment): PaymentStatus
    {
        $reference = $payment->getProviderReference();
        if ($reference === null || $reference === '') {
            return $payment->getStatus();
        }
        $this->followUps->finish($payment);
        $reported = $this->registry->get($payment->getProvider())->fetchPayment($reference);
        if ($this->change->follow($payment, $reported)) {
            $this->followUps->finish($payment);
        } else {
            // The provider also calls the webhook when money of a paid payment goes back.
            $this->followMoney($payment, $reported);
        }

        return $payment->getStatus();
    }

    /**
     * A paid payment keeps its status while part of it is refunded, and a charged-back one while the bank takes more.
     */
    private function followMoney(SubmissionPayment $payment, ProviderPayment $reported): void
    {
        $status = $payment->getStatus();
        if ($status === PaymentStatus::ChargedBack) {
            $this->change->followChargeback($payment, $reported);
        }
        if ($status === PaymentStatus::Completed) {
            $this->orders->followRefunds($payment, $reported);
        }
        if (\in_array($status, [PaymentStatus::ChargedBack, PaymentStatus::Refunded], true)) {
            $this->orders->finishRefunds($payment);
        }
    }
}

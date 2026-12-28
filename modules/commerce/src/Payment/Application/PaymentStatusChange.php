<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\NativeClock;
use Yiggle\Hive\Payment\Domain\Model\PaymentFollowUp;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Payment\Domain\Repository\SubmissionPaymentStoreInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * What a payment's new status means for its submission and order, once the change is claimed.
 *
 * @internal
 */
final readonly class PaymentStatusChange
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private SubmissionPaymentStoreInterface $payments,
        private OrderPayments $orders,
        private PaymentOutcomes $outcomes,
        private ClockInterface $clock = new NativeClock(),
        private LoggerInterface $logger = new NullLogger(),
    ) {
    }

    /**
     * The webhook and the customer's return often arrive together: the second sees what the first stored.
     *
     * @return bool whether the status changed; what is told about it waits in the payment
     */
    public function follow(SubmissionPayment $payment, ProviderPayment $reported): bool
    {
        return $this->payments->exclusively($payment->getSubmission(), function () use ($payment, $reported): bool {
            $from = $payment->getStatus();
            $to = $reported->effectiveStatus();
            if ($from === $to || ! $from->canTransitionTo($to) || $payment->getFollowUp() !== null || $this->isTooLittle($payment, $reported)) {
                return false;
            }
            $payment->transitionTo($to, $this->clock->now());
            $payment->followUpWith($this->apply($payment, $from, $reported));

            return true;
        });
    }

    /**
     * The bank took more of a payment it took back before.
     */
    public function followChargeback(SubmissionPayment $payment, ProviderPayment $reported): void
    {
        if ($reported->chargedBackMinor > $payment->getChargedBackMinor() && $payment->recordChargeback($reported->chargedBackMinor, $this->clock->now())) {
            $this->submissions->save($payment->getSubmission());
        }
    }

    private function apply(SubmissionPayment $payment, PaymentStatus $from, ProviderPayment $reported): PaymentFollowUp
    {
        $submission = $payment->getSubmission();
        $to = $payment->getStatus();
        if ($to === PaymentStatus::ChargedBack) {
            $this->recordChargeback($payment, $reported);
        }
        // A cancelled submission stays cancelled, even when an old attempt is paid after all.
        $completes = $to === PaymentStatus::Completed && ! $submission->getStatus()->isFinal();
        if ($completes) {
            $submission->complete();
        }
        $isLatest = $this->payments->latestOf($submission) === $payment;
        $paysOrder = $this->orders->follow($this->orders->orderOf($payment), $payment, $isLatest);
        $this->submissions->save($submission);
        $followUp = new PaymentFollowUp($from, $to, $isLatest, $completes, $paysOrder);
        if ($completes) {
            $this->outcomes->keep($submission);
        }
        if ($followUp->isUnpaid()) {
            $this->outcomes->giveBack($submission);
        }

        return $followUp;
    }

    /**
     * It stays open, so nothing is delivered for it and it shows among the open payments.
     */
    private function isTooLittle(SubmissionPayment $payment, ProviderPayment $reported): bool
    {
        if ($reported->status !== PaymentStatus::Completed || $reported->covers($payment->getAmount())) {
            return false;
        }
        $this->logger->critical('Yiggle Hive: payment {payment} was paid with another amount or currency than was asked, so it was not accepted.', [
            'payment' => $payment->getId(),
            'asked' => $payment->getAmountMinor() . ' ' . $payment->getCurrency(),
            'paid' => $reported->paid?->minor . ' ' . $reported->paid?->currency,
        ]);

        return true;
    }

    /**
     * Someone has to settle a chargeback, so it shows under "To do" again.
     */
    private function recordChargeback(SubmissionPayment $payment, ProviderPayment $reported): void
    {
        $payment->recordChargeback($reported->chargedBackMinor, $this->clock->now());
        $submission = $payment->getSubmission();
        if ($submission->getForm()->getSubmissionSettings()->followsUp()) {
            $submission->markUnhandled();
        }
    }
}

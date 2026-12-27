<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Payment\Domain\Event\PaymentChargedBackEvent;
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
    private const array UNPAID = [PaymentStatus::Failed, PaymentStatus::Expired, PaymentStatus::Cancelled];

    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private SubmissionPaymentStoreInterface $payments,
        private OrderPayments $orders,
        private PaymentOutcomes $outcomes,
        private EventDispatcherInterface $events,
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    public function apply(SubmissionPayment $payment, PaymentStatus $oldStatus, PaymentStatus $newStatus, ProviderPayment $reported): void
    {
        $submission = $payment->getSubmission();
        $chargedBack = $newStatus === PaymentStatus::ChargedBack;
        if ($chargedBack) {
            $this->recordChargeback($payment, $reported);
        }
        // A cancelled submission stays cancelled, even when an old attempt is paid after all.
        $completes = $newStatus === PaymentStatus::Completed && ! $submission->getStatus()->isFinal();
        if ($completes) {
            $submission->complete();
        }
        $isLatest = $this->payments->latestOf($submission) === $payment;
        $order = $this->orders->orderOf($payment);
        $orderPaid = $this->orders->follow($order, $payment, $isLatest);
        $this->submissions->save($submission);

        $this->orders->announce($order, $payment, $newStatus, $orderPaid);
        if ($chargedBack) {
            $this->events->dispatch(new PaymentChargedBackEvent($submission->getForm(), $submission, $payment));
        }
        if ($completes) {
            $this->outcomes->paid($submission);
        }
        if ($isLatest && \in_array($newStatus, self::UNPAID, true)) {
            $this->outcomes->unpaid($submission, $oldStatus);
        }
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

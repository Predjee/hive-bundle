<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Payment\Domain\Event\PaymentChargedBackEvent;
use Yiggle\Hive\Payment\Domain\Model\PaymentFollowUp;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Payment\Domain\Repository\SubmissionPaymentStoreInterface;

/**
 * Tells the rest of Hive and the host about a change of a payment that is stored already. What listeners store and that they
 * were told go together, so one that fails is told again and one that did its work is not.
 *
 * @internal
 */
final readonly class PaymentFollowUps
{
    public function __construct(
        private SubmissionPaymentStoreInterface $payments,
        private OrderPayments $orders,
        private PaymentOutcomes $outcomes,
        private EventDispatcherInterface $events,
    ) {
    }

    public function finish(SubmissionPayment $payment): void
    {
        $due = $payment->getFollowUp();
        if ($due === null) {
            return;
        }
        if ($due->to === PaymentStatus::Refunded) {
            // First and by itself, as it asks the provider about earlier refunds.
            $this->orders->recordRefund($payment);
        }
        $this->payments->exclusively($payment->getSubmission(), function () use ($payment): void {
            $due = $payment->getFollowUp();
            if ($due !== null) {
                $payment->followUpWith(null);
                // Before anybody is told, as a listener may read it again.
                $this->payments->save($payment);
                $this->tell($payment, $due);
            }
        });
    }

    private function tell(SubmissionPayment $payment, PaymentFollowUp $due): void
    {
        $submission = $payment->getSubmission();
        $this->orders->announce($payment, $due);
        if ($due->to === PaymentStatus::ChargedBack) {
            $this->events->dispatch(new PaymentChargedBackEvent($submission->getForm(), $submission, $payment));
        }
        if ($due->completes) {
            $this->outcomes->paid($submission);
        }
        if ($due->isUnpaid()) {
            $this->outcomes->unpaid($submission, $due->from);
        }
    }
}

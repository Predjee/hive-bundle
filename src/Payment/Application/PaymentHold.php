<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Yiggle\Hive\Discount\Application\DiscountCodeHolds;
use Yiggle\Hive\Discount\Application\DiscountCodeTaken;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Payment\Domain\Repository\SubmissionPaymentStoreInterface;
use Yiggle\Hive\Submission\Application\Availability\SubmissionReservations;
use Yiggle\Hive\Submission\Application\Capacity\CapacityExceeded;
use Yiggle\Hive\Submission\Application\Capacity\CapacityService;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * What a submission holds while its payment is open: its place, its discount code and the items it reserves.
 *
 * @internal
 */
final readonly class PaymentHold
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private SubmissionPaymentStoreInterface $payments,
        private ?CapacityService $capacity = null,
        private ?DiscountCodeHolds $discountHolds = null,
        private ?SubmissionReservations $reservations = null,
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    /**
     * The place is reserved before the payment starts, outside the lock so the provider call never holds it.
     */
    public function take(FormInterface $form, SubmissionInterface $submission, string $alias): SubmissionPayment
    {
        $reserve = fn (): SubmissionPayment => $this->reserve($form, $submission, $alias);

        return $this->capacity?->guard($form, $submission->getData(), $reserve, $submission->getUuid()) ?? $reserve();
    }

    /**
     * After a failed start: the attempt is marked failed and what the submission held is given back.
     */
    public function release(SubmissionInterface $submission, ?SubmissionPayment $payment, \Throwable $reason): void
    {
        if ($payment !== null) {
            $payment->transitionTo(PaymentStatus::Failed);
            $this->submissions->save($submission);
        }
        if (! $reason instanceof DiscountCodeTaken) {
            $this->discountHolds?->release($submission->getData());
        }
        // A refusal under the capacity lock rolled back and held nothing new.
        if (! $reason instanceof CapacityExceeded) {
            $this->reservations?->release($submission);
        }
    }

    private function reserve(FormInterface $form, SubmissionInterface $submission, string $alias): SubmissionPayment
    {
        $this->discountHolds?->renew($submission->getData());
        $payment = new SubmissionPayment(Submission::of($submission), $submission->getTotalAmountMinor() ?? 0, $submission->getCurrency(), $alias);
        $now = $this->clock->now();
        $payment->markStarted($now);
        $this->payments->add($payment);
        $submission->startHold($now);
        $submission->awaitPayment();
        $this->submissions->save($submission);
        $this->reservations?->hold($form, $submission, $submission->getData());

        return $payment;
    }
}

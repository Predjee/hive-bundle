<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Payment\Application\Prepaid\HeldMoney;
use Yiggle\Hive\Payment\Application\Prepaid\PrepaidProvider;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Payment\Domain\Repository\SubmissionPaymentStoreInterface;
use Yiggle\Hive\Submission\Application\Availability\SubmissionHoldsInterface;
use Yiggle\Hive\Submission\Application\Capacity\CapacityExceeded;
use Yiggle\Hive\Submission\Application\Capacity\CapacityGuardInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * What a submission holds while its payment is open: its place, its discount code, what was paid before and the items it reserves.
 *
 * @internal
 */
final readonly class PaymentHold
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private SubmissionPaymentStoreInterface $payments,
        private ?CapacityGuardInterface $capacity = null,
        private HeldMoney $money = new HeldMoney(),
        private ?SubmissionHoldsInterface $reservations = null,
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
        $this->money->release($submission, $reason);
        // A refusal under the capacity lock rolled back and held nothing new.
        if (! $reason instanceof CapacityExceeded) {
            $this->reservations?->release($submission);
        }
    }

    private function reserve(FormInterface $form, SubmissionInterface $submission, string $alias): SubmissionPayment
    {
        $due = $this->money->hold($submission);
        $payment = new SubmissionPayment($submission, $due, $submission->getCurrency(), $due > 0 ? $alias : PrepaidProvider::ALIAS);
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

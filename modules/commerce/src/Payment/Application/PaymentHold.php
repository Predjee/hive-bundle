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
use Yiggle\Hive\Shared\Domain\Money\Money;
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
    /**
     * A customer who comes back, or clicks twice, goes on with the attempt of a moment ago.
     */
    private const string SAME_ATTEMPT = '-5 minutes';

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
    public function take(FormInterface $form, SubmissionInterface $submission, string $alias): PaymentAttempt
    {
        $reserve = fn (): PaymentAttempt => $this->payments->exclusively($submission, fn (): PaymentAttempt => $this->reserve($form, $submission, $alias));

        return $this->capacity?->guard($form, $submission->getData(), $reserve, $submission->getUuid()) ?? $reserve();
    }

    /**
     * @return bool false when another request started it first; its checkout is the one that counts
     */
    public function started(SubmissionPayment $payment, ProviderCheckout $checkout): bool
    {
        return $this->payments->exclusively($payment->getSubmission(), static function () use ($payment, $checkout): bool {
            if ($payment->getProviderReference() !== null) {
                return false;
            }
            $payment->recordCheckout($checkout->reference, $checkout->checkoutUrl);

            return true;
        });
    }

    /**
     * After a failed start: the attempt is marked failed and what the submission held is given back.
     */
    public function release(SubmissionInterface $submission, ?SubmissionPayment $payment, \Throwable $reason): void
    {
        if ($submission->getStatus()->isFinal()) {
            // Paid while this request wanted to start: what it holds is the customer's.
            return;
        }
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

    private function reserve(FormInterface $form, SubmissionInterface $submission, string $alias): PaymentAttempt
    {
        if ($submission->getStatus()->isFinal()) {
            throw new \RuntimeException('The submission is already completed or cancelled.');
        }
        $due = new Money($this->money->hold($submission), $submission->getCurrency());
        $provider = $due->minor > 0 ? $alias : PrepaidProvider::ALIAS;
        $now = $this->clock->now();
        $latest = $this->payments->latestOf($submission);
        $earlier = $latest === null ? null : SubmissionPayment::of($latest);
        $isUnderway = $earlier?->isUnderway($due, $provider, $now->modify(self::SAME_ATTEMPT)) === true;
        $payment = $earlier !== null && $isUnderway ? $earlier : $this->attempt($submission, $due, $provider, $now);
        $submission->startHold($now);
        $submission->awaitPayment();
        $this->submissions->save($submission);
        $this->reservations?->hold($form, $submission, $submission->getData());

        return new PaymentAttempt($payment, ! $isUnderway);
    }

    private function attempt(SubmissionInterface $submission, Money $due, string $provider, \DateTimeImmutable $now): SubmissionPayment
    {
        $payment = new SubmissionPayment($submission, $due->minor, $due->currency, $provider);
        $payment->markStarted($now);
        $this->payments->add($payment);

        return $payment;
    }
}

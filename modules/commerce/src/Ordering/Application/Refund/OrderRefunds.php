<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Refund;

use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Ordering\Domain\Model\RefundRequest;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Ordering\Domain\Repository\RefundRepositoryInterface;
use Yiggle\Hive\Payment\Application\PaymentProviderRegistryInterface;
use Yiggle\Hive\Payment\Application\RefundingPaymentProviderInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPaymentInterface;
use Yiggle\Hive\Payment\Domain\Repository\SubmissionPaymentStoreInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * The amount always comes from the order lines. A refund is reserved under the order lock before the provider is
 * called, so parallel requests never send the same money back twice; the idempotency key makes a repeated request
 * return the refund it already made.
 *
 * @internal
 */
final readonly class OrderRefunds
{
    private const int MAX_KEY_LENGTH = 64;

    private RefundSettlement $settlement;

    public function __construct(
        private RefundRepositoryInterface $refunds,
        private SubmissionPaymentStoreInterface $payments,
        private PaymentProviderRegistryInterface $providers,
        EventDispatcherInterface $events,
        private ClockInterface $clock,
        private LoggerInterface $logger = new NullLogger(),
    ) {
        $this->settlement = new RefundSettlement($refunds, $payments, $events, $clock, $logger);
    }

    /**
     * It is paid, something is left, and its payment provider can refund or the seller pays back by hand.
     */
    public function canRefund(OrderInterface $order): bool
    {
        $payment = $this->paidPayment($order);

        return $order->getState()->hasRefundableMoney()
            && ($this->isByHand($order) || ($payment !== null && $this->refundingProvider($payment) !== null))
            && RefundCalculator::leftMinor($order, $this->refunds->forOrder($order)) > 0;
    }

    /**
     * Paid by transfer or in cash: the seller pays it back too, and Hive does the rest.
     */
    public function isByHand(OrderInterface $order): bool
    {
        return $order->getPaymentMethod() === OrderPaymentMethod::Offline && $this->paidPayment($order) === null;
    }

    /**
     * Refunds nothing.
     *
     * @param array<int, int>|null $selection quantity per order line id; null for everything that is left
     * @throws RefundNotPossible
     */
    public function preview(OrderInterface $order, ?array $selection): RefundPlan
    {
        return RefundCalculator::plan($order, $this->refunds->forOrder($order), $selection);
    }

    /**
     * @param array<int, int>|null $selection quantity per order line id; null for everything that is left
     *
     * @throws RefundNotPossible
     */
    public function refund(OrderInterface $order, ?array $selection, string $idempotencyKey, bool $releasePlaces = false): RefundInterface
    {
        self::assertKey($idempotencyKey);
        $payment = $this->isByHand($order) ? null : $this->paidPayment($order) ?? throw RefundNotPossible::because(RefundNotPossible::NOT_PAID);
        $provider = $payment === null ? null : $this->refundingProvider($payment) ?? throw RefundNotPossible::because(RefundNotPossible::PROVIDER_CANNOT_REFUND);

        $refund = $this->refunds->reserve($order, $idempotencyKey, fn (array $earlier): Refund => $this->newRefund($order, $payment, $earlier, $selection, $idempotencyKey, $releasePlaces));
        if ($refund->getProviderReference() === null && ! $refund->getStatus()->isFinal()) {
            $this->send($refund, $provider);
        }

        return $refund;
    }

    public function canSendBack(SubmissionPaymentInterface $payment): bool
    {
        return $this->refundingProvider($payment) !== null;
    }

    /**
     * The order, its lines and the payment it keeps stay as they are.
     *
     * @throws RefundNotPossible
     */
    public function refundExtraPayment(OrderInterface $order, SubmissionPaymentInterface $payment, string $idempotencyKey): RefundInterface
    {
        self::assertKey($idempotencyKey);
        if ($payment->getSubmission() !== $order->getSubmission() || $order->keeps($payment) || $payment->getStatus() !== PaymentStatus::Completed) {
            throw RefundNotPossible::because(RefundNotPossible::NOT_EXTRA);
        }
        $provider = $this->refundingProvider($payment) ?? throw RefundNotPossible::because(RefundNotPossible::PROVIDER_CANNOT_REFUND);
        $refund = $this->refunds->reserve($order, $idempotencyKey, fn (array $earlier): Refund => $this->extraRefund($order, $payment, $idempotencyKey, $earlier));
        if ($refund->getProviderReference() === null && ! $refund->getStatus()->isFinal()) {
            $this->send($refund, $provider);
        }

        return $refund;
    }

    /**
     * An extra payment is refunded once, unless an earlier refund of it failed.
     *
     * @param list<RefundInterface> $earlier
     */
    private function extraRefund(OrderInterface $order, SubmissionPaymentInterface $payment, string $idempotencyKey, array $earlier): Refund
    {
        foreach ($earlier as $made) {
            if ($made->getPayment()?->getId() === $payment->getId() && $made->getStatus() !== RefundStatus::Failed) {
                throw RefundNotPossible::because(RefundNotPossible::NOT_EXTRA);
            }
        }

        return Refund::ofExtraPayment(Order::of($order), SubmissionPayment::of($payment), \count($earlier) + 1, $idempotencyKey, $this->clock->now());
    }

    /**
     * Sends again the ones the provider never received, and finishes the ones an interruption left half done.
     */
    public function sync(OrderInterface $order): void
    {
        foreach ($this->refunds->forOrder($order) as $refund) {
            $this->settlement->tell($refund);
            try {
                $this->refresh($refund);
            } catch (\Throwable $exception) {
                $this->logger->warning('Yiggle Hive: the status of refund {refund} could not be refreshed.', [
                    'refund' => $refund->getId(),
                    'exception' => $exception,
                ]);
            }
        }
    }

    /**
     * A refund the provider never received is sent again; one it has is settled with the status it reports.
     */
    private function refresh(RefundInterface $refund): void
    {
        $reference = $refund->getProviderReference();
        $payment = $refund->getPayment();
        $provider = $payment === null ? null : $this->refundingProvider($payment);
        if ($refund->getStatus()->isFinal() || ($payment !== null && $provider === null)) {
            return;
        }
        if ($reference === null || $payment === null) {
            $this->send($refund, $provider);

            return;
        }
        $this->settlement->settle($refund, $provider->fetchRefundStatus($payment, $reference), null);
    }

    /**
     * Only the part the bundle does not know of yet.
     *
     * @param int|null $refundedAtProviderMinor what the provider refunded of the payment in total; null for all of it
     */
    public function recordProviderRefund(OrderInterface $order, SubmissionPaymentInterface $payment, ?int $refundedAtProviderMinor = null): ?RefundInterface
    {
        if (! $order->keeps($payment)) {
            return null;
        }
        $this->sync($order);
        $known = $this->refunds->forOrder($order);
        if (! $order->getState()->hasRefundableMoney() || RefundCalculator::leftMinor($order, $known) <= 0 || ProviderRefundPlan::unreportedMinor($order, $known, $refundedAtProviderMinor ?? $payment->getAmountMinor(), $payment->getAmountMinor()) <= 0) {
            return null;
        }

        // The provider's running total names the refund, so the same report recorded twice is one refund.
        $key = Refund::PROVIDER_KEY_PREFIX . $payment->getId() . ($refundedAtProviderMinor === null ? '' : ':' . $refundedAtProviderMinor);
        try {
            $refund = $this->refunds->reserve($order, $key, function (array $earlier) use ($order, $payment, $key, $refundedAtProviderMinor): Refund {
                $plan = ProviderRefundPlan::of($order, $earlier, ProviderRefundPlan::unreportedMinor($order, $earlier, $refundedAtProviderMinor ?? $payment->getAmountMinor(), $payment->getAmountMinor()));

                return new Refund(Order::of($order), SubmissionPayment::of($payment), \count($earlier) + 1, new RefundRequest($key, $this->clock->now()), $plan->amount->minor, $plan->lines);
            });
        } catch (RefundNotPossible) {
            // Another request recorded the same money between the check and the lock.
            return null;
        }
        $this->settlement->settle($refund, RefundStatus::Refunded, null);

        return $refund;
    }

    /**
     * @param list<RefundInterface>         $earlier
     * @param array<int, int>|null $selection
     */
    private function newRefund(OrderInterface $order, ?SubmissionPaymentInterface $payment, array $earlier, ?array $selection, string $key, bool $releasePlaces = false): Refund
    {
        $plan = RefundCalculator::plan($order, $earlier, $selection);

        return new Refund(Order::of($order), $payment === null ? null : SubmissionPayment::of($payment), \count($earlier) + 1, new RefundRequest($key, $this->clock->now(), $releasePlaces), $plan->amount->minor, $plan->lines);
    }

    /**
     * A provider that cannot be reached leaves the refund pending without a reference; sync() or the same request again
     * sends it with the same idempotency key.
     *
     * @throws RefundNotPossible
     */
    private function send(RefundInterface $refund, ?RefundingPaymentProviderInterface $provider): void
    {
        $order = $refund->getOrder();
        $share = RefundShare::ofPayment($refund, $this->refunds->forOrder($order));
        $payment = $refund->getPayment();
        if ($share === 0 || $payment === null || $provider === null) {
            $this->settlement->settle($refund, RefundStatus::Refunded, null);

            return;
        }
        try {
            $answer = $provider->refund($payment, new Money($share, $order->getCurrency()), $refund->getIdempotencyKey());
        } catch (\Throwable $exception) {
            $this->logger->error('Yiggle Hive: refund {refund} could not be sent to the payment provider.', [
                'refund' => $refund->getId(),
                'exception' => $exception,
            ]);

            throw RefundNotPossible::because(RefundNotPossible::PROVIDER_FAILED, $exception);
        }

        $this->settlement->settle($refund, $answer->status, $answer->reference);
    }

    private static function assertKey(string $idempotencyKey): void
    {
        if ($idempotencyKey === '' || \strlen($idempotencyKey) > self::MAX_KEY_LENGTH || str_starts_with($idempotencyKey, Refund::PROVIDER_KEY_PREFIX)) {
            throw new \InvalidArgumentException('A refund needs an idempotency key of at most 64 characters.');
        }
    }

    private function paidPayment(OrderInterface $order): ?SubmissionPaymentInterface
    {
        foreach ($this->payments->paymentsOf($order->getSubmission()) as $payment) {
            if ($order->keeps($payment) && \in_array($payment->getStatus(), [PaymentStatus::Completed, PaymentStatus::Refunded], true)) {
                return $payment;
            }
        }

        return null;
    }

    private function refundingProvider(SubmissionPaymentInterface $payment): ?RefundingPaymentProviderInterface
    {
        try {
            $provider = $this->providers->get($payment->getProvider());
        } catch (\InvalidArgumentException) {
            return null;
        }

        return $provider instanceof RefundingPaymentProviderInterface ? $provider : null;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Symfony\Component\Clock\ClockInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Payment\Domain\Repository\SubmissionPaymentStoreInterface;

/**
 * One checkout per attempt, however many requests ask for it.
 *
 * @internal
 */
final readonly class PaymentStart
{
    private const int TRIES = 40;

    private const float SECONDS = 0.25;

    public function __construct(
        private PaymentProviderRegistryInterface $providers,
        private SubmissionPaymentStoreInterface $payments,
        private PaymentHold $hold,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return bool whether this request started it
     */
    public function start(PaymentAttempt $attempt): bool
    {
        $payment = $attempt->payment;
        if (! $attempt->isNew && $this->isStartedElsewhere($payment)) {
            return false;
        }
        $provider = $payment->getProvider();
        // A request that stopped halfway may have made a checkout already. Nobody ever saw its address, so nobody pays there.
        $checkout = $this->providers->get($provider)->startPayment($payment) ?? throw new \RuntimeException(\sprintf('Payment provider "%s" did not start the payment.', $provider));

        return $this->hold->started($payment, $checkout);
    }

    /**
     * Outside any lock: the other request waits for the provider.
     */
    private function isStartedElsewhere(SubmissionPayment $payment): bool
    {
        for ($try = 0; $try < self::TRIES; ++$try) {
            if ($payment->getProviderReference() !== null) {
                return true;
            }
            if ($payment->getStatus() !== PaymentStatus::Open) {
                throw new \RuntimeException('Another request could not start this payment.');
            }
            $this->clock->sleep(self::SECONDS);
            $this->payments->reread($payment);
        }

        return false;
    }
}

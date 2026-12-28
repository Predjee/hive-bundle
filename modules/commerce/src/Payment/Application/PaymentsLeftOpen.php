<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Payment\Application\Message\FollowPayment;
use Yiggle\Hive\Payment\Domain\Model\PaymentLeftOpen;
use Yiggle\Hive\Payment\Domain\Repository\SubmissionPaymentStoreInterface;

/**
 * For a webhook that never came, and for work an interruption left half done.
 *
 * @internal
 */
final readonly class PaymentsLeftOpen
{
    private const string PERIOD = '-30 days';

    /**
     * Until then the customer's return and the webhook do it.
     */
    private const string WAIT = '-10 minutes';

    public function __construct(
        private SubmissionPaymentStoreInterface $payments,
        private MessageBusInterface $bus,
        private ClockInterface $clock,
    ) {
    }

    public function follow(): void
    {
        $now = $this->clock->now();
        $due = array_filter($this->payments->leftOpen($now->modify(self::PERIOD), $now->modify(self::WAIT)), static fn (PaymentLeftOpen $payment): bool => $payment->isDue($now));
        $ids = array_values(array_map(static fn (PaymentLeftOpen $payment): string => $payment->id, $due));
        if ($ids === []) {
            return;
        }
        $this->payments->checked($ids, $now);
        foreach ($ids as $id) {
            $this->bus->dispatch(new FollowPayment($id));
        }
    }
}

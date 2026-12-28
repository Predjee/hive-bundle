<?php

declare(strict_types=1);

namespace Yiggle\HiveStripe;

use Psr\Log\LoggerInterface;
use Yiggle\HiveStripe\Client\StripeClient;
use Yiggle\HiveStripe\Client\StripeRefusal;

/**
 * What banks took back. Stripe takes the money when a dispute starts, and returns it when you win.
 *
 * @internal
 */
final readonly class Chargebacks
{
    private const array TAKEN = ['needs_response', 'under_review', 'lost'];

    public function __construct(
        private StripeClient $stripe,
        private LoggerInterface $logger,
    ) {
    }

    public function of(string $chargeId, string $currency): int
    {
        try {
            $disputes = $this->stripe->get('disputes', [
                'charge' => $chargeId,
            ])['data'] ?? [];
        } catch (StripeRefusal $refusal) {
            // That the customer paid is known, and has to reach the order.
            $this->logger->error('Stripe does not tell about a disputed payment. Give the key the right to read disputes.', [
                'charge' => $chargeId,
                'exception' => $refusal,
            ]);

            return 0;
        }
        $taken = 0;
        foreach (\is_array($disputes) ? $disputes : [] as $dispute) {
            if (\is_array($dispute) && \in_array($dispute['status'] ?? null, self::TAKEN, true) && strtoupper((string) ($dispute['currency'] ?? '')) === $currency) {
                $taken += (int) ($dispute['amount'] ?? 0);
            }
        }

        return StripeAmount::toMinor($taken, $currency);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\HiveStripe;

use Yiggle\HiveStripe\Client\StripeClient;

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
    ) {
    }

    public function of(string $chargeId, string $currency): int
    {
        $disputes = $this->stripe->get('disputes', [
            'charge' => $chargeId,
        ])['data'] ?? [];
        $taken = 0;
        foreach (\is_array($disputes) ? $disputes : [] as $dispute) {
            if (\is_array($dispute) && \in_array($dispute['status'] ?? null, self::TAKEN, true) && strtoupper((string) ($dispute['currency'] ?? '')) === $currency) {
                $taken += (int) ($dispute['amount'] ?? 0);
            }
        }

        return StripeAmount::toMinor($taken, $currency);
    }
}

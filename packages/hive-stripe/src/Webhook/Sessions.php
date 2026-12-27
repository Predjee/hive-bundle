<?php

declare(strict_types=1);

namespace Yiggle\HiveStripe\Webhook;

use Yiggle\HiveStripe\Client\StripeClient;

/**
 * Which session an event is about: Stripe tells of a refund or dispute by the payment it belongs to.
 *
 * @internal
 */
final readonly class Sessions
{
    public function __construct(
        private StripeClient $stripe,
    ) {
    }

    /**
     * @param array<mixed> $event
     */
    public function in(array $event): ?string
    {
        $about = \is_array($event['data'] ?? null) && \is_array($event['data']['object'] ?? null) ? $event['data']['object'] : [];
        if (($about['object'] ?? null) === 'checkout.session') {
            return \is_string($about['id'] ?? null) ? $about['id'] : null;
        }
        $intent = $about['payment_intent'] ?? null;

        return \is_string($intent) ? $this->paidWith($intent) : null;
    }

    private function paidWith(string $intent): ?string
    {
        $found = $this->stripe->get('checkout/sessions', [
            'payment_intent' => $intent,
            'limit' => 1,
        ])['data'] ?? [];
        $id = \is_array($found) && \is_array($found[0] ?? null) ? $found[0]['id'] ?? null : null;

        return \is_string($id) ? $id : null;
    }
}

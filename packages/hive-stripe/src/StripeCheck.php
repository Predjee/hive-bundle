<?php

declare(strict_types=1);

namespace Yiggle\HiveStripe;

use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\HiveStripe\Client\StripeClient;
use Yiggle\HiveStripe\Client\StripeRefusal;

/**
 * Whether Stripe answers to this key, and can tell when a payment changes.
 *
 * @internal
 */
final readonly class StripeCheck implements SetupCheckInterface
{
    public function __construct(
        private StripeClient $stripe,
        #[\SensitiveParameter]
        private string $webhookSecret,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        if (! $this->stripe->isConfigured()) {
            return [CheckResult::error(Stripe::NAME, 'There is no key, so nobody can pay with Stripe. Set hive_stripe.key.')];
        }
        try {
            $this->stripe->get('checkout/sessions', [
                'limit' => 1,
            ]);
        } catch (\RuntimeException $exception) {
            return [CheckResult::error(Stripe::NAME, 'Stripe: ' . $exception->getMessage())];
        }

        if (! $this->readsDisputes()) {
            return [CheckResult::warning(Stripe::NAME, 'It answers, but the key may not read disputes, so an order does not show that a bank took the money back. Give the key that right at Stripe.')];
        }

        return [$this->webhookSecret === ''
            ? CheckResult::warning(Stripe::NAME, 'It answers. Without hive_stripe.webhook_secret anybody can make the site ask Stripe about a payment; add the webhook endpoint and its secret.')
            : CheckResult::ok(Stripe::NAME, 'It answers.')];
    }

    /**
     * A restricted key can lack it without anybody noticing before the first dispute.
     */
    private function readsDisputes(): bool
    {
        try {
            $this->stripe->get('disputes', [
                'limit' => 1,
            ]);

            return true;
        } catch (StripeRefusal) {
            return false;
        }
    }
}

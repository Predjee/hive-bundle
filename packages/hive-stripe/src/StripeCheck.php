<?php

declare(strict_types=1);

namespace Yiggle\HiveStripe;

use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\HiveStripe\Client\StripeClient;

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
            // What a restricted key can lack without anybody noticing before the first dispute.
            foreach (['checkout/sessions', 'disputes'] as $list) {
                $this->stripe->get($list, [
                    'limit' => 1,
                ]);
            }
        } catch (\RuntimeException $exception) {
            return [CheckResult::error(Stripe::NAME, 'Stripe: ' . $exception->getMessage())];
        }

        return [$this->webhookSecret === ''
            ? CheckResult::warning(Stripe::NAME, 'It answers. Without hive_stripe.webhook_secret anybody can make the site ask Stripe about a payment; add the webhook endpoint and its secret.')
            : CheckResult::ok(Stripe::NAME, 'It answers.')];
    }
}

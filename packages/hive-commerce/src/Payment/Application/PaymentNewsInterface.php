<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

/**
 * For a provider with a webhook of its own shape: say which payment has news, and its status is fetched from the provider.
 *
 * @api
 * @use-only
 */
interface PaymentNewsInterface
{
    /**
     * One that is not known here is left alone.
     *
     * @throws \RuntimeException when the provider cannot be reached; let the webhook answer 500, so it tries again
     */
    public function about(string $provider, string $transactionId): void;
}

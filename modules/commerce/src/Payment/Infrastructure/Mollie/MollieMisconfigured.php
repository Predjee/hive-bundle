<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Infrastructure\Mollie;

use Yiggle\Hive\Shared\Application\Check\Misconfiguration;

/**
 * @internal
 */
final class MollieMisconfigured extends \LogicException
{
    public static function noKey(): self
    {
        return new self(
            'Mollie is not configured, so no Mollie payment can be created or refreshed. Set the environment variable'
            . ' YIGGLE_HIVE_MOLLIE_API_KEY (or "yiggle_hive.commerce.payment.mollie.api_key"), or choose another payment'
            . ' provider on the form. '
            . Misconfiguration::CHECK_HINT,
        );
    }

    public static function webhookOnLocalhost(): self
    {
        return new self(
            'Mollie cannot call a webhook on localhost. Set "yiggle_hive.commerce.payment.mollie.webhook_url_base"'
            . ' to a public tunnel URL, or use the "fake" payment provider for local testing.',
        );
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\HiveSendcloud;

use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\HiveSendcloud\Client\SendcloudClient;

/**
 * Whether Sendcloud answers, and has something to send with.
 *
 * @internal
 */
final readonly class SendcloudCheck implements SetupCheckInterface
{
    public function __construct(
        private Sendcloud $sendcloud,
        private SendcloudClient $client,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        if (! $this->client->isConfigured()) {
            return [CheckResult::error(Sendcloud::NAME, 'There are no keys, so Sendcloud makes no labels. Set hive_sendcloud.key and hive_sendcloud.secret.')];
        }
        try {
            $options = $this->sendcloud->options();
        } catch (ShippingFailed $failed) {
            return [CheckResult::error(Sendcloud::NAME, 'Sendcloud: ' . $failed->reason())];
        }

        return [$options === []
            ? CheckResult::warning(Sendcloud::NAME, 'It answers and has no way to send. Turn on a carrier in Sendcloud under Settings > Carriers, or see hive_sendcloud.carriers.')
            : CheckResult::ok(Sendcloud::NAME, \sprintf('It answers, with %d ways to send.', \count($options)))];
    }
}

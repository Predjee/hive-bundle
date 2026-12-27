<?php

declare(strict_types=1);

namespace Yiggle\HiveSendcloud;

use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;

/**
 * Whether Sendcloud answers, and has something to send with.
 *
 * @internal
 */
final readonly class SendcloudCheck implements SetupCheckInterface
{
    public function __construct(
        private Sendcloud $sendcloud,
    ) {
    }

    #[\Override]
    public function check(): array
    {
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

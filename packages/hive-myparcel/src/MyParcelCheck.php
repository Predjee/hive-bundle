<?php

declare(strict_types=1);

namespace Yiggle\HiveMyParcel;

use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\HiveMyParcel\Client\MyParcelClient;

/**
 * Whether MyParcel answers to this key. It only reads.
 *
 * @internal
 */
final readonly class MyParcelCheck implements SetupCheckInterface
{
    public function __construct(
        private MyParcelClient $client,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        if (! $this->client->isConfigured()) {
            return [CheckResult::error(MyParcel::NAME, 'There is no key, so MyParcel makes no labels. Set hive_myparcel.key.')];
        }
        try {
            $this->client->get('shipments', [
                'size' => 1,
            ]);
        } catch (ShippingFailed $failed) {
            return [CheckResult::error(MyParcel::NAME, 'MyParcel: ' . $failed->reason())];
        }

        return [CheckResult::ok(MyParcel::NAME, 'It answers.')];
    }
}

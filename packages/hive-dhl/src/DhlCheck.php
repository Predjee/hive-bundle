<?php

declare(strict_types=1);

namespace Yiggle\HiveDhl;

use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\HiveDhl\Client\DhlClient;

/**
 * Whether DHL answers to this account.
 *
 * @internal
 */
final readonly class DhlCheck implements SetupCheckInterface
{
    /**
     * It asks for a parcel nobody has, as DHL has no question that changes nothing and proves who asks.
     */
    private const string NOBODYS_PARCEL = '000000000000';

    public function __construct(
        private DhlClient $client,
        private Account $account,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        if ($this->account->key === '') {
            return [CheckResult::error(Dhl::NAME, 'There is no key, so DHL makes no labels. Set hive_dhl.key.')];
        }
        try {
            $this->client->ask('GET', DhlClient::SHIPPING . 'orders', [
                'shipment' => self::NOBODYS_PARCEL,
            ], accepted: [400, 404]);
        } catch (ShippingFailed $failed) {
            return [CheckResult::error(Dhl::NAME, 'DHL: ' . $failed->reason())];
        }

        return [$this->account->isSandbox
            ? CheckResult::warning(Dhl::NAME, 'It answers. This is its sandbox: no label is a real one. Turn hive_dhl.sandbox off before you sell.')
            : CheckResult::ok(Dhl::NAME, 'It answers.')];
    }
}

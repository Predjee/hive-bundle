<?php

declare(strict_types=1);

namespace Yiggle\HiveDhl;

use Yiggle\Hive\Shop\Application\Shipping\ReturnLabelsInterface;
use Yiggle\Hive\Shop\Application\Shipping\Shipment;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\Hive\Shop\Application\Shipping\ShippingOption;
use Yiggle\Hive\Shop\Application\Shipping\ShippingServiceInterface;
use Yiggle\Hive\Shop\Domain\ShippingLabel;
use Yiggle\HiveDhl\Client\DhlClient;

/**
 * Labels of DHL Paket, for a shop that sends from Germany.
 *
 * @internal
 */
final readonly class Dhl implements ShippingServiceInterface, ReturnLabelsInterface
{
    public const string NAME = 'DHL';

    public const string RETOURE = 'retoure';

    private const string TRACKING = 'https://www.dhl.de/de/privatkunden/pakete-empfangen/verfolgen.html?piececode=';

    /**
     * DHL says so for a parcel it does not know, and for one it has already.
     */
    private const int NOTHING_TO_CANCEL = 400;

    public function __construct(
        private DhlClient $client,
        private Payload $payload,
        private Account $account,
        private string $labelFormat,
    ) {
    }

    #[\Override]
    public function name(): string
    {
        return self::NAME;
    }

    #[\Override]
    public function options(): array
    {
        return array_map(static fn (Product $product): ShippingOption => new ShippingOption($product->value, $product->label()), $this->account->products());
    }

    #[\Override]
    public function label(Shipment $shipment): ShippingLabel
    {
        $answer = $this->client->ask('POST', DhlClient::SHIPPING . 'orders', [
            'docFormat' => 'PDF',
            'printFormat' => $this->labelFormat,
        ], $this->payload->of($shipment));
        $parcel = \is_array($answer['items'] ?? null) ? $answer['items'][0] ?? null : null;

        return self::made(\is_array($parcel) ? $parcel : []);
    }

    #[\Override]
    public function cancel(string $reference): void
    {
        $this->client->ask('DELETE', DhlClient::SHIPPING . 'orders', [
            'profile' => Payload::PROFILE,
            'shipment' => $reference,
        ], accepted: [self::NOTHING_TO_CANCEL]);
    }

    #[\Override]
    public function returnOptions(): array
    {
        return $this->account->returnReceivers === [] ? [] : [new ShippingOption(self::RETOURE, 'DHL Retoure')];
    }

    #[\Override]
    public function returnLabel(Shipment $shipment): ShippingLabel
    {
        $country = $shipment->from->country;
        $receiver = $this->account->returnReceivers[$country] ?? throw DhlClient::failed(\sprintf('there is no return receiver for %s. Add it to hive_dhl.return_receivers.', $country));

        return self::made($this->client->ask('POST', DhlClient::RETURNS . 'orders', [
            'labelType' => 'SHIPMENT_LABEL',
        ], $this->payload->ofReturn($shipment, $receiver)));
    }

    /**
     * DHL has no way to call one off: a label nobody uses goes nowhere.
     */
    #[\Override]
    public function cancelReturn(string $reference): void
    {
    }

    /**
     * @param array<mixed> $parcel
     *
     * @throws ShippingFailed
     */
    private static function made(array $parcel): ShippingLabel
    {
        $number = $parcel['shipmentNo'] ?? null;
        if (! \is_string($number) || $number === '') {
            throw DhlClient::failed('it does not say which parcel this is.');
        }

        return new ShippingLabel($number, DhlClient::file($parcel['label'] ?? null), ShippingLabel::PDF, $number, self::TRACKING . rawurlencode($number));
    }
}

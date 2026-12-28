<?php

declare(strict_types=1);

namespace Yiggle\HiveMyParcel;

use Yiggle\Hive\Shop\Application\Shipping\PickupPointSearch;
use Yiggle\Hive\Shop\Application\Shipping\PickupPointsInterface;
use Yiggle\Hive\Shop\Application\Shipping\Shipment;
use Yiggle\Hive\Shop\Application\Shipping\ShippingAddress;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\Hive\Shop\Application\Shipping\ShippingOption;
use Yiggle\Hive\Shop\Application\Shipping\ShippingServiceInterface;
use Yiggle\Hive\Shop\Domain\ShippingLabel;
use Yiggle\HiveMyParcel\Client\MyParcelClient;

/**
 * Labels and pick-up points of PostNL, DHL, DPD and UPS, for a shop with an account at MyParcel in the Netherlands.
 *
 * @internal
 */
final readonly class MyParcel implements ShippingServiceInterface, PickupPointsInterface
{
    public const string NAME = 'MyParcel';

    private const int SECONDS = 20;

    /**
     * A customer waits for it.
     */
    private const int SECONDS_IN_CHECKOUT = 4;

    /**
     * @param list<string> $carriers
     */
    public function __construct(
        private MyParcelClient $client,
        private Payload $payload,
        private PickupLocations $locations,
        private array $carriers,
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
        $options = [];
        foreach (array_map(Carrier::from(...), $this->carriers) as $carrier) {
            array_push($options, ...array_map(static fn (Way $way): ShippingOption => new ShippingCode($carrier, $way)->option(), $carrier->ways()));
        }

        return $options;
    }

    #[\Override]
    public function label(Shipment $shipment): ShippingLabel
    {
        $code = ShippingCode::of($shipment->option);
        $id = $this->client->announce($this->payload->of($shipment, $code, $this->pointOf($shipment, $code)));
        try {
            $label = $this->client->label($id);
            $barcode = $this->barcodeOf($id);
        } catch (ShippingFailed $failed) {
            $this->cancel($id);

            throw $failed;
        }

        return new ShippingLabel($id, $label, ShippingLabel::PDF, $barcode, $barcode === null ? null : self::trackingUrl($barcode, $shipment->to));
    }

    #[\Override]
    public function cancel(string $reference): void
    {
        $this->client->remove($reference);
    }

    #[\Override]
    public function pickupPoints(string $option, PickupPointSearch $search): array
    {
        return \array_slice($this->locations->near(ShippingCode::of($option)->carrier, $search->country, $search->postalCode, $search->street ?? '', self::SECONDS_IN_CHECKOUT), 0, $search->limit);
    }

    /**
     * @return array<string, string>|null
     *
     * @throws ShippingFailed
     */
    private function pointOf(Shipment $shipment, ShippingCode $code): ?array
    {
        return $code->way !== Way::Pickup || $shipment->pickupPoint === null
            ? null
            : $this->locations->details($shipment->pickupPoint, $code->carrier, $shipment->to->country, $shipment->to->postalCode, $shipment->to->street, self::SECONDS);
    }

    /**
     * @throws ShippingFailed
     */
    private function barcodeOf(string $id): ?string
    {
        $shipments = $this->client->get('shipments/' . $id)['shipments'] ?? null;
        $barcode = \is_array($shipments) && \is_array($shipments[0] ?? null) ? $shipments[0]['barcode'] ?? null : null;

        return \is_string($barcode) && $barcode !== '' ? $barcode : null;
    }

    private static function trackingUrl(string $barcode, ShippingAddress $to): string
    {
        return 'https://myparcel.me/track-trace/' . implode('/', array_map(rawurlencode(...), [$barcode, str_replace(' ', '', $to->postalCode), $to->country]));
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\HiveSendcloud;

use Yiggle\Hive\Ordering\Application\Business\BusinessProfileInterface;
use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Shop\Application\Shipping\PickupPoint;
use Yiggle\Hive\Shop\Application\Shipping\PickupPointSearch;
use Yiggle\Hive\Shop\Application\Shipping\PickupPointsInterface;
use Yiggle\Hive\Shop\Application\Shipping\ReturnLabelsInterface;
use Yiggle\Hive\Shop\Application\Shipping\Shipment;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\Hive\Shop\Application\Shipping\ShippingOption;
use Yiggle\Hive\Shop\Application\Shipping\ShippingServiceInterface;
use Yiggle\Hive\Shop\Domain\ShippingLabel;
use Yiggle\HiveSendcloud\Client\SendcloudClient;

/**
 * Labels, tracking and pick-up points of every carrier in a Sendcloud account.
 *
 * @internal
 */
final readonly class Sendcloud implements ShippingServiceInterface, PickupPointsInterface, ReturnLabelsInterface
{
    public const string NAME = 'Sendcloud';

    /**
     * Sharp enough for a label printer.
     */
    private const int DPI = 300;

    private const int CONFLICT = 409;

    /**
     * A customer waits for it.
     */
    private const int SECONDS_IN_CHECKOUT = 4;

    /**
     * @param list<string> $carriers
     */
    public function __construct(
        private SendcloudClient $client,
        private Payload $payload,
        private SendcloudReturns $returns,
        private BusinessProfileInterface $business,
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
        return $this->optionsFor([
            'from_address' => [
                'country_code' => $this->business->country(),
            ],
        ]);
    }

    #[\Override]
    public function returnOptions(): array
    {
        return $this->optionsFor([
            'to_address' => [
                'country_code' => $this->business->country(),
            ],
            'functionalities' => [
                'returns' => true,
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $asked
     *
     * @return list<ShippingOption>
     *
     * @throws ShippingFailed
     */
    private function optionsFor(array $asked): array
    {
        $answer = $this->client->post('shipping-options', $asked);
        $options = [];
        foreach ($answer->data as $one) {
            $code = $one['code'] ?? null;
            if (\is_string($code) && ($this->carriers === [] || \in_array($one['carrier']['code'] ?? null, $this->carriers, true))) {
                $options[] = new ShippingOption($code, (string) ($one['name'] ?? $code), ($one['requirements']['is_service_point_required'] ?? false) === true);
            }
        }
        usort($options, static fn (ShippingOption $a, ShippingOption $b): int => strnatcasecmp($a->label, $b->label));

        return $options;
    }

    #[\Override]
    public function label(Shipment $shipment): ShippingLabel
    {
        $made = $this->announce($shipment, $shipment->reference);
        // The same parcel was announced before and called off since: Sendcloud keeps its reference taken.
        if ($made['known'] && str_contains(self::statusOf($made['shipment']), 'CANCEL')) {
            $made = $this->announce($shipment, $shipment->reference . '-' . bin2hex(random_bytes(3)));
        }
        $parcel = self::parcelOf($made['shipment']);
        $reason = SendcloudClient::firstOf($made['shipment']['errors'] ?? null);
        if ($reason !== null || str_contains(self::statusOf($made['shipment']), 'FAILED')) {
            throw SendcloudClient::failed($reason ?? 'the carrier did not take the parcel.');
        }

        return new ShippingLabel(
            (string) ($made['shipment']['id'] ?? throw SendcloudClient::failed('it does not say which parcel this is.')),
            $this->fileOf($parcel),
            ShippingLabel::PNG,
            \is_string($parcel['tracking_number'] ?? null) ? $parcel['tracking_number'] : null,
            \is_string($parcel['tracking_url'] ?? null) ? $parcel['tracking_url'] : null,
        );
    }

    #[\Override]
    public function cancel(string $reference): void
    {
        // Called off already, or too late for it.
        $this->client->post('shipments/' . rawurlencode($reference) . '/cancel', accepted: [404, self::CONFLICT]);
    }

    #[\Override]
    public function returnLabel(Shipment $shipment): ShippingLabel
    {
        return $this->returns->label($shipment);
    }

    #[\Override]
    public function cancelReturn(string $reference): void
    {
        $this->returns->cancel($reference);
    }

    #[\Override]
    public function pickupPoints(string $option, PickupPointSearch $search): array
    {
        $answer = $this->client->get('service-points', [
            'country_code' => $search->country,
            'address' => Joined::with(', ', [$search->street, trim($search->postalCode . ' ' . $search->city)]),
            // "postnl:standard/service_point" is of PostNL.
            'carrier_code' => explode(':', $option)[0],
            'limit' => $search->limit,
        ], self::SECONDS_IN_CHECKOUT);
        $points = [];
        foreach (\is_array($answer->data['results'] ?? null) ? $answer->data['results'] : [] as $point) {
            $address = $point['address'] ?? [];
            $points[] = new PickupPoint((string) $point['id'], (string) $point['name'], trim(($address['street'] ?? '') . ' ' . ($address['house_number'] ?? '')), (string) ($address['city'] ?? ''), \is_int($point['distance'] ?? null) ? $point['distance'] : null);
        }
        usort($points, static fn (PickupPoint $a, PickupPoint $b): int => ($a->meters ?? \PHP_INT_MAX) <=> ($b->meters ?? \PHP_INT_MAX));

        return \array_slice($points, 0, $search->limit);
    }

    /**
     * @return array{known: bool, shipment: array<mixed>} known when this reference had a label before
     *
     * @throws ShippingFailed
     */
    private function announce(Shipment $shipment, string $reference): array
    {
        $answer = $this->client->post('shipments/announce', [
            'label_details' => [
                'mime_type' => ShippingLabel::PNG,
                'dpi' => self::DPI,
            ],
            'external_reference_id' => $reference,
            ...$this->payload->of($shipment),
        ], [self::CONFLICT]);

        return [
            'known' => $answer->status === self::CONFLICT,
            'shipment' => $answer->data === [] ? throw SendcloudClient::failed('it already has a parcel with this reference.') : $answer->data,
        ];
    }

    /**
     * @param array<mixed> $shipment
     *
     * @return array<mixed>
     */
    private static function parcelOf(array $shipment): array
    {
        $parcel = \is_array($shipment['parcels'] ?? null) ? $shipment['parcels'][0] ?? null : null;

        return \is_array($parcel) ? $parcel : [];
    }

    /**
     * @param array<mixed> $shipment
     */
    private static function statusOf(array $shipment): string
    {
        $status = self::parcelOf($shipment)['status'] ?? null;

        return \is_array($status) ? strtoupper((string) ($status['code'] ?? '')) : '';
    }

    /**
     * It comes along with one parcel; else Sendcloud says where it is.
     *
     * @param array<mixed> $parcel
     *
     * @throws ShippingFailed
     */
    private function fileOf(array $parcel): string
    {
        $file = $parcel['label_file'] ?? null;
        if (\is_string($file) && $file !== '') {
            $content = base64_decode(preg_replace('~^data:[^,]*,~', '', $file) ?? '', true);

            return $content === false ? throw SendcloudClient::failed('the label cannot be read.') : $content;
        }
        $documents = \is_array($parcel['documents'] ?? null) ? $parcel['documents'] : [];
        $label = array_find($documents, static fn (mixed $document): bool => \is_array($document) && ($document['type'] ?? null) === 'label');

        return \is_array($label) && \is_string($label['link'] ?? null) ? $this->client->file($label['link'], ShippingLabel::PNG) : throw SendcloudClient::failed('it gives no label file.');
    }
}

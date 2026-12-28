<?php

declare(strict_types=1);

namespace Yiggle\HiveMyParcel;

use Yiggle\Hive\Shop\Application\Shipping\PickupPoint;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\HiveMyParcel\Client\MyParcelClient;

/**
 * Where a carrier keeps parcels near an address.
 *
 * @internal
 */
final readonly class PickupLocations
{
    public function __construct(
        private MyParcelClient $client,
    ) {
    }

    /**
     * @return list<PickupPoint> the nearest first
     *
     * @throws ShippingFailed
     */
    public function near(Carrier $carrier, string $country, string $postalCode, string $street, int $seconds): array
    {
        $points = [];
        foreach ($this->found($carrier, $country, $postalCode, $street, $seconds) as $code => $place) {
            $points[] = new PickupPoint((string) $code, $place['location_name'], trim($place['street'] . ' ' . $place['number']), $place['city'], $place['meters']);
        }
        usort($points, static fn (PickupPoint $a, PickupPoint $b): int => ($a->meters ?? \PHP_INT_MAX) <=> ($b->meters ?? \PHP_INT_MAX));

        return $points;
    }

    /**
     * A label needs all of it, and an order keeps the code only.
     *
     * @return array<string, string>
     *
     * @throws ShippingFailed
     */
    public function details(string $code, Carrier $carrier, string $country, string $postalCode, string $street, int $seconds): array
    {
        $place = $this->found($carrier, $country, $postalCode, $street, $seconds)[$code] ?? throw MyParcelClient::failed('the pick-up point of the customer is not there any more. Ask for another, or send it to the address.');
        unset($place['meters']);

        return $place;
    }

    /**
     * @return array<string, array{location_code: string, location_name: string, retail_network_id: string, street: string, number: string, postal_code: string, city: string, meters: int|null}> by code
     *
     * @throws ShippingFailed
     */
    private function found(Carrier $carrier, string $country, string $postalCode, string $street, int $seconds): array
    {
        $data = $this->client->get('pickup_locations', [
            'platform' => 'myparcel',
            'carrier' => $carrier->id(),
            'cc' => $country,
            'postal_code' => $postalCode,
            'number' => preg_match('~\s(\d+)~', $street, $number) === 1 ? $number[1] : '1',
        ], $seconds);
        $places = [];
        foreach (\is_array($data['pickup_locations'] ?? null) ? $data['pickup_locations'] : [] as $one) {
            $place = \is_array($one) ? self::place($one) : null;
            if ($place !== null) {
                $places[$place['location_code']] = $place;
            }
        }

        return $places;
    }

    /**
     * @param array<mixed> $one
     *
     * @return array{location_code: string, location_name: string, retail_network_id: string, street: string, number: string, postal_code: string, city: string, meters: int|null}|null
     */
    private static function place(array $one): ?array
    {
        $address = \is_array($one['address'] ?? null) ? $one['address'] : [];
        $location = \is_array($one['location'] ?? null) ? $one['location'] : [];
        $text = static fn (mixed $value): string => \is_scalar($value) ? (string) $value : '';
        $code = $text($location['location_code'] ?? null);

        return $code === '' ? null : [
            'location_code' => $code,
            'location_name' => $text($location['location_name'] ?? null),
            'retail_network_id' => $text($location['retail_network_id'] ?? null),
            'street' => $text($address['street'] ?? null),
            'number' => $text($address['number'] ?? null) . $text($address['number_suffix'] ?? null),
            'postal_code' => $text($address['postal_code'] ?? null),
            'city' => $text($address['city'] ?? null),
            'meters' => is_numeric($location['distance'] ?? null) ? (int) $location['distance'] : null,
        ];
    }
}

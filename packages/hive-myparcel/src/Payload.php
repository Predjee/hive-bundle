<?php

declare(strict_types=1);

namespace Yiggle\HiveMyParcel;

use Yiggle\Hive\Shop\Application\Shipping\Shipment;
use Yiggle\Hive\Shop\Application\Shipping\ShippingAddress;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\HiveMyParcel\Client\MyParcelClient;

/**
 * A shipment as MyParcel reads it.
 *
 * @internal
 */
final readonly class Payload
{
    /**
     * Their post finds an address by postal code and number.
     */
    private const array WITH_A_NUMBER = ['NL', 'BE'];

    public function __construct(
        private int $defaultWeight,
    ) {
    }

    /**
     * @param array<string, string>|null $point where the customer collects it
     *
     * @return array<string, mixed>
     *
     * @throws ShippingFailed
     */
    public function of(Shipment $shipment, ShippingCode $code, ?array $point = null): array
    {
        return [
            'reference_identifier' => $shipment->reference,
            'recipient' => self::recipient($shipment->to),
            'options' => [
                ...$code->way->options(),
                'label_description' => mb_substr($shipment->contents->orderNumber, 0, 45),
            ],
            ...$point === null ? [] : [
                'pickup' => $point,
            ],
            'physical_properties' => [
                'weight' => max(1, $shipment->contents->grams ?: $this->defaultWeight),
            ],
            'carrier' => $code->carrier->id(),
        ];
    }

    /**
     * @return array<string, string>
     *
     * @throws ShippingFailed
     */
    private static function recipient(ShippingAddress $address): array
    {
        return array_filter([
            'cc' => $address->country,
            'person' => mb_substr($address->name, 0, 40),
            'company' => mb_substr($address->contact->company ?? '', 0, 50),
            ...self::street($address),
            'postal_code' => $address->postalCode,
            'city' => $address->city,
            'email' => $address->contact->email ?? '',
            'phone' => $address->contact->phone ?? '',
        ], static fn (string $part): bool => $part !== '');
    }

    /**
     * "Damrak 1-3a" is number 1 with suffix 3a, and "Plein 1944 5" number 5.
     *
     * @return array<string, string>
     *
     * @throws ShippingFailed
     */
    public static function street(ShippingAddress $address): array
    {
        if (! \in_array($address->country, self::WITH_A_NUMBER, true)) {
            return [
                'street' => $address->street,
            ];
        }
        if (preg_match('~^(?<street>.+?)[\s,]+(?<number>\d{1,5})(?:\s*(?:[\-/]\s*|(?=[a-z]))(?<suffix>[\w\-/ ]{1,6}))?$~iu', trim($address->street), $parts) !== 1) {
            throw MyParcelClient::failed(\sprintf('the address "%s" has no house number it can read.', $address->street));
        }

        return [
            'street' => trim($parts['street'], ' ,'),
            'number' => $parts['number'],
            'number_suffix' => trim($parts['suffix'] ?? ''),
        ];
    }
}

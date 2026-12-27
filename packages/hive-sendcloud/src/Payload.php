<?php

declare(strict_types=1);

namespace Yiggle\HiveSendcloud;

use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Shop\Application\Shipping\Shipment;
use Yiggle\Hive\Shop\Application\Shipping\ShippingAddress;

/**
 * A shipment as Sendcloud reads it.
 *
 * @internal
 */
final readonly class Payload
{
    public function __construct(
        private ?int $senderAddress,
        private int $defaultWeight,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function of(Shipment $shipment): array
    {
        $value = $shipment->contents->value();

        return [
            'from_address' => $this->senderAddress === null ? self::address($shipment->from) : [
                'sender_address_id' => $this->senderAddress,
            ],
            'to_address' => self::address($shipment->to),
            'ship_with' => [
                'type' => 'shipping_option_code',
                'properties' => [
                    'shipping_option_code' => $shipment->option,
                ],
            ],
            'order_number' => $shipment->contents->orderNumber,
            'total_order_price' => [
                'value' => Currency::of($value->currency)->toDecimal($value->minor),
                'currency' => $value->currency,
            ],
            'parcels' => [[
                'weight' => [
                    'value' => number_format(max(1, $shipment->contents->grams ?: $this->defaultWeight) / 1000, 3, '.', ''),
                    'unit' => 'kg',
                ],
            ]],
            ...$shipment->pickupPoint === null ? [] : [
                'to_service_point' => [
                    'id' => ctype_digit($shipment->pickupPoint) ? (int) $shipment->pickupPoint : $shipment->pickupPoint,
                ],
            ],
        ];
    }

    /**
     * From the customer to where the shop takes goods back.
     *
     * @return array<string, mixed>
     */
    public function ofReturn(Shipment $shipment): array
    {
        $value = $shipment->contents->value();

        return [
            'from_address' => self::address($shipment->from),
            'to_address' => self::address($shipment->to),
            'ship_with' => [
                'type' => 'shipping_option_code',
                'shipping_option_code' => $shipment->option,
            ],
            'weight' => [
                'value' => max(1, $shipment->contents->grams ?: $this->defaultWeight) / 1000,
                'unit' => 'kg',
            ],
            'order_number' => $shipment->contents->orderNumber,
            'external_reference' => $shipment->reference,
            'total_order_value' => [
                'value' => (float) Currency::of($value->currency)->toDecimal($value->minor),
                'currency' => $value->currency,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function address(ShippingAddress $address): array
    {
        return array_filter([
            'name' => $address->name,
            'company_name' => $address->contact->company ?? '',
            'address_line_1' => $address->street,
            'house_number' => self::houseNumber($address->street),
            'postal_code' => $address->postalCode,
            'city' => $address->city,
            'country_code' => $address->country,
            'phone_number' => $address->contact->phone ?? '',
            'email' => $address->contact->email ?? '',
        ], static fn (string $part): bool => $part !== '');
    }

    /**
     * "Damrak 1-3a" is number 1-3a, "12 Rue de Rivoli" number 12; some carriers ask for it apart.
     */
    private static function houseNumber(string $street): string
    {
        return preg_match('~(?:^(\d+\s?[a-z]?)\s|\s(\d+[\s\-/]?\w{0,6})$)~iu', trim($street), $match) === 1 ? trim($match[1] !== '' ? $match[1] : $match[2] ?? '') : '';
    }
}

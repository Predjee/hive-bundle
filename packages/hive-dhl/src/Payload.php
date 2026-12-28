<?php

declare(strict_types=1);

namespace Yiggle\HiveDhl;

use Symfony\Component\Intl\Countries;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Shop\Application\Shipping\Shipment;
use Yiggle\Hive\Shop\Application\Shipping\ShippingAddress;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\HiveDhl\Client\DhlClient;

/**
 * A shipment as DHL reads it.
 *
 * @internal
 */
final readonly class Payload
{
    /**
     * The group of users in the business customer portal; everybody has this one.
     */
    public const string PROFILE = 'STANDARD_GRUPPENPROFIL';

    private const int SHORTEST_REFERENCE = 8;

    private const int LONGEST_REFERENCE = 35;

    public function __construct(
        private Account $account,
        private int $defaultWeight,
    ) {
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ShippingFailed
     */
    public function of(Shipment $shipment): array
    {
        $product = Product::tryFrom($shipment->option) ?? throw DhlClient::failed(\sprintf('it has no product "%s". Choose another at the delivery method.', $shipment->option));
        $number = $shipment->contents->orderNumber;
        $length = \strlen($number);

        return [
            'profile' => self::PROFILE,
            'shipments' => [[
                'product' => $product->value,
                'billingNumber' => $this->account->billingNumber($product),
                ...$length < self::SHORTEST_REFERENCE || $length > self::LONGEST_REFERENCE ? [] : [
                    'refNo' => $number,
                ],
                'shipper' => self::address($shipment->from),
                'consignee' => self::address($shipment->to),
                'details' => [
                    'weight' => $this->weight($shipment),
                ],
            ]],
        ];
    }

    /**
     * From the customer to the address DHL keeps at the receiver.
     *
     * @return array<string, mixed>
     */
    public function ofReturn(Shipment $shipment, string $receiver): array
    {
        $value = $shipment->contents->value();

        return [
            'receiverId' => $receiver,
            'customerReference' => mb_substr($shipment->contents->orderNumber, 0, self::LONGEST_REFERENCE),
            'shipper' => self::address($shipment->from),
            'itemWeight' => $this->weight($shipment),
            'itemValue' => [
                'currency' => $value->currency,
                'value' => (float) Currency::of($value->currency)->toDecimal($value->minor),
            ],
        ];
    }

    /**
     * @return array{uom: string, value: int}
     */
    private function weight(Shipment $shipment): array
    {
        return [
            'uom' => 'g',
            'value' => max(1, $shipment->contents->grams ?: $this->defaultWeight),
        ];
    }

    /**
     * The street keeps its house number, which DHL reads from it.
     *
     * @return array<string, string>
     */
    private static function address(ShippingAddress $address): array
    {
        $company = $address->contact->company ?? '';

        return array_filter([
            'name1' => mb_substr($company !== '' ? $company : $address->name, 0, 50),
            'name2' => $company !== '' && $company !== $address->name ? mb_substr($address->name, 0, 50) : '',
            'addressStreet' => mb_substr($address->street, 0, 50),
            'postalCode' => $address->postalCode,
            'city' => mb_substr($address->city, 0, 40),
            'country' => Countries::getAlpha3Code($address->country),
            'email' => $address->contact->email ?? '',
        ], static fn (string $part): bool => $part !== '');
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Bridge;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\Shipping\ParcelContents;
use Yiggle\Hive\Shop\Application\Shipping\PickupPointSearch;
use Yiggle\Hive\Shop\Application\Shipping\Shipment;
use Yiggle\Hive\Shop\Application\Shipping\ShippedGoods;
use Yiggle\Hive\Shop\Application\Shipping\ShippingAddress;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\Hive\Shop\Application\Shipping\ShippingOption;
use Yiggle\HiveMyParcel\HiveMyParcelBundle;
use Yiggle\HiveMyParcel\MyParcel;
use Yiggle\HiveMyParcel\Payload;
use Yiggle\HiveMyParcel\Way;

/**
 * Against the answers in the API reference of MyParcel.
 */
final class MyParcelTest extends TestCase
{
    /**
     * @var list<array{string, string, array<mixed>, list<string>}> method, address, body and headers
     */
    private array $asked = [];

    public function testAParcelGetsItsLabel(): void
    {
        $myParcel = $this->myParcel(self::made(), new MockResponse('%PDF'), self::withBarcode());
        $label = $myParcel->label($this->parcel('postnl:signed', 'Damrak 1-3a'));

        self::assertSame(['12345', '%PDF', 'application/pdf', '3SMYPA1'], [$label->reference, $label->content, $label->mimeType, $label->trackingNumber]);
        self::assertSame('https://myparcel.me/track-trace/3SMYPA1/1012LG/NL', $label->trackingUrl);
        self::assertContains('Authorization: basic ' . base64_encode('a-key'), $this->asked[0][3]);
        self::assertContains('Content-Type: application/vnd.shipment+json;version=1.1;charset=utf-8', $this->asked[0][3]);
        self::assertSame('https://api.myparcel.nl/shipment_labels/12345?format=A6', $this->asked[1][1]);
        self::assertSame([
            'reference_identifier' => 'a-parcel',
            'recipient' => [
                'cc' => 'NL',
                'person' => 'Jan Bakker',
                'street' => 'Damrak',
                'number' => '1',
                'number_suffix' => '3a',
                'postal_code' => '1012 LG',
                'city' => 'Amsterdam',
            ],
            'options' => [
                'package_type' => 1,
                'signature' => 1,
                'label_description' => 'ABCD-2345',
            ],
            'physical_properties' => [
                'weight' => 250,
            ],
            'carrier' => 1,
        ], $this->asked[0][2]['data']['shipments'][0]);
    }

    public function testNothingIsLeftBehindWhenThereIsNoLabel(): void
    {
        $myParcel = $this->myParcel(self::made(), new JsonMockResponse([
            'data' => [
                'payment_instructions' => [],
            ],
        ], [
            'http_code' => 402,
        ]), new MockResponse('', [
            'http_code' => 204,
        ]));
        try {
            $myParcel->label($this->parcel('postnl:parcel'));
            self::fail('There was no label.');
        } catch (ShippingFailed $failed) {
            self::assertStringContainsString('paid first', $failed->reason());
        }
        self::assertSame(['DELETE', 'https://api.myparcel.nl/shipments/12345'], \array_slice($this->asked[2], 0, 2));
    }

    public function testACustomerCollectsItNearby(): void
    {
        $points = new JsonMockResponse([
            'data' => [
                'pickup_locations' => [self::place('far', '900'), self::place('near', '100')],
            ],
        ]);
        $myParcel = $this->myParcel($points, clone $points, self::made(), new MockResponse('%PDF'), self::withBarcode(), clone $points);
        $found = $myParcel->pickupPoints('postnl:pickup', new PickupPointSearch('NL', '1012 LG', 'Damrak 1'));
        self::assertSame(['near', 'near, Dam 9, Amsterdam', 100], [$found[0]->id, $found[0]->text(), $found[0]->meters]);

        $myParcel->label($this->parcel('postnl:pickup', point: 'near'));
        $sent = $this->asked[2][2]['data']['shipments'][0];
        self::assertSame(4, $sent['options']['delivery_type']);
        self::assertSame([
            'location_code' => 'near',
            'location_name' => 'near',
            'retail_network_id' => 'PNPNL-01',
            'street' => 'Dam',
            'number' => '9',
            'postal_code' => '1012JS',
            'city' => 'Amsterdam',
        ], $sent['pickup']);

        $this->expectException(ShippingFailed::class);
        $myParcel->label($this->parcel('postnl:pickup', point: 'closed'));
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function streets(): iterable
    {
        yield 'a number' => ['Damrak 1', ['Damrak', '1', '']];
        yield 'a letter' => ['Lange Voorhout 12b', ['Lange Voorhout', '12', 'b']];
        yield 'a floor' => ['Eerste Helmersstraat 104-3', ['Eerste Helmersstraat', '104', '3']];
        yield 'a street with a number' => ['Plein 1944 5', ['Plein 1944', '5', '']];
        yield 'an apostrophe' => ["'t Hoenstraat 7 hs", ["'t Hoenstraat", '7', 'hs']];
    }

    /**
     * @param list<string> $parts
     */
    #[DataProvider('streets')]
    public function testAnAddressIsReadInParts(string $street, array $parts): void
    {
        self::assertSame($parts, array_values(Payload::street(new ShippingAddress('Jan', $street, '1012 LG', 'Amsterdam', 'NL'))));
    }

    public function testAnAddressAbroadStaysOneLineAndOneWithoutANumberIsRefused(): void
    {
        self::assertSame([
            'street' => '12 Rue de Rivoli',
        ], Payload::street(new ShippingAddress('Jeanne', '12 Rue de Rivoli', '75001', 'Paris', 'FR')));

        $this->expectException(ShippingFailed::class);
        Payload::street(new ShippingAddress('Jan', 'Damrak', '1012 LG', 'Amsterdam', 'NL'));
    }

    public function testWhatGoesWrongIsSaidInWords(): void
    {
        foreach ([
            'it does not accept the API key.' => new MockResponse('{}', [
                'http_code' => 401,
            ]),
            'Postal code is not valid' => new JsonMockResponse([
                'message' => 'data.shipments[0].recipient.postal_code - validation error',
                'errors' => [[
                    'status' => 0,
                    '3505' => [
                        'fields' => ['data.shipments[0].recipient.postal_code'],
                        'human' => ['Postal code is not valid'],
                    ],
                ]],
            ], [
                'http_code' => 422,
            ]),
            'Something else' => new JsonMockResponse([
                'message' => 'Something else',
            ], [
                'http_code' => 400,
            ]),
            'it does not answer. Try again in a moment.' => new MockResponse('', [
                'error' => 'timeout',
            ]),
        ] as $reason => $answer) {
            try {
                $this->myParcel($answer)->label($this->parcel('postnl:parcel'));
                self::fail('No label was made.');
            } catch (ShippingFailed $failed) {
                self::assertSame($reason, $failed->reason());
            }
        }
    }

    /**
     * MyParcel charges one when it is made, used or not.
     */
    public function testADigitalStampCannotBeMade(): void
    {
        foreach (Way::cases() as $way) {
            self::assertContains($way->options()['package_type'], [1, 2]);
        }
        self::assertSame(['postnl:parcel', 'postnl:signed', 'postnl:mailbox', 'postnl:pickup'], array_map(static fn (ShippingOption $option): string => $option->code, $this->myParcel()->options()));

        $this->expectException(ShippingFailed::class);
        $this->myParcel()->label($this->parcel('postnl:digital_stamp'));
    }

    private static function made(): JsonMockResponse
    {
        return new JsonMockResponse([
            'data' => [
                'ids' => [[
                    'id' => 12345,
                    'reference_identifier' => 'a-parcel',
                ]],
            ],
        ]);
    }

    private static function withBarcode(): JsonMockResponse
    {
        return new JsonMockResponse([
            'data' => [
                'shipments' => [[
                    'id' => 12345,
                    'status' => 2,
                    'barcode' => '3SMYPA1',
                ]],
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function place(string $code, string $distance): array
    {
        return [
            'address' => [
                'cc' => 'NL',
                'street' => 'Dam',
                'number' => '9',
                'number_suffix' => '',
                'postal_code' => '1012JS',
                'city' => 'Amsterdam',
            ],
            'location' => [
                'distance' => $distance,
                'location_code' => $code,
                'location_name' => $code,
                'retail_network_id' => 'PNPNL-01',
            ],
        ];
    }

    private function myParcel(MockResponse ...$answers): MyParcel
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.build_dir', sys_get_temp_dir());
        $extension = new HiveMyParcelBundle()->getContainerExtension();
        self::assertNotNull($extension);
        $extension->load([[
            'key' => 'a-key',
        ]], $container);
        $container->register(HttpClientInterface::class)->setSynthetic(true)->setPublic(true);
        $container->getDefinition(MyParcel::class)->setPublic(true);
        $container->compile();
        $container->set(HttpClientInterface::class, new MockHttpClient(function (string $method, string $url, array $options) use (&$answers): MockResponse {
            $this->asked[] = [$method, $url, \is_string($options['body'] ?? null) && $options['body'] !== '' ? json_decode($options['body'], true, 512, \JSON_THROW_ON_ERROR) : [], $options['headers']];

            return array_shift($answers) ?? throw new \LogicException('Not expected: ' . $url);
        }));
        $myParcel = $container->get(MyParcel::class);
        self::assertInstanceOf(MyParcel::class, $myParcel);

        return $myParcel;
    }

    private function parcel(string $option, string $street = 'Damrak 1', ?string $point = null): Shipment
    {
        return new Shipment(
            'a-parcel',
            $option,
            new ShippingAddress('Shirts', 'Kade 5', '3011 AA', 'Rotterdam', 'NL'),
            new ShippingAddress('Jan Bakker', $street, '1012 LG', 'Amsterdam', 'NL'),
            new ParcelContents('ABCD-2345', 250, [new ShippedGoods('Shirt', 1, 250, new Money(2000, 'EUR'))]),
            $point,
        );
    }
}

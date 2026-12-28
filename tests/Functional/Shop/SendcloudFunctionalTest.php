<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\Fulfilment\DeliveriesInterface;
use Yiggle\Hive\Shop\Application\Shipping\ParcelContents;
use Yiggle\Hive\Shop\Application\Shipping\PickupPointSearch;
use Yiggle\Hive\Shop\Application\Shipping\Shipment;
use Yiggle\Hive\Shop\Application\Shipping\ShippedGoods;
use Yiggle\Hive\Shop\Application\Shipping\ShippingAddress;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\Hive\Shop\Domain\DeliveryRate;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;
use Yiggle\Hive\Shop\Domain\ParcelState;
use Yiggle\Hive\Shop\Domain\ShippingChoice;
use Yiggle\Hive\Tests\Kernel\SendcloudTestKernel;
use Yiggle\HiveSendcloud\Client\SendcloudClient;
use Yiggle\HiveSendcloud\Sendcloud;
use Yiggle\HiveSendcloud\SendcloudCheck;

/**
 * Against the answers in Sendcloud's documentation of API version 3.
 */
final class SendcloudFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    private const string SHIPMENT = '9f1c2f6e-0f0d-4d3b-9d25-5f1b7a1d2c3e';

    /**
     * @var list<array{string, string, array<string, mixed>}> method, path and body or query
     */
    private array $asked = [];

    #[\Override]
    protected static function getKernelClass(): string
    {
        return SendcloudTestKernel::class;
    }

    public function testAnOrderGetsItsLabelAndTheCarrierTellsWhereItIs(): void
    {
        $order = $this->paidOrder();
        $this->sendcloudAnswers(new JsonMockResponse($this->shipment(), [
            'http_code' => 201,
        ]));
        $this->client->jsonRequest('POST', '/admin/api/hive/shop/orders/' . $order->getSubmission()->getUuid() . '/shipped', []);
        self::assertResponseIsSuccessful();

        [$method, $path, $body] = $this->asked[0];
        self::assertSame(['POST', '/api/v3/shipments/announce'], [$method, $path]);
        self::assertSame([
            'name' => 'Jan Bakker',
            'address_line_1' => 'Damrak 1',
            'house_number' => '1',
            'postal_code' => '1012 AB',
            'city' => 'Amsterdam',
            'country_code' => 'NL',
            'email' => 'jan@example.test',
        ], $body['to_address']);
        self::assertSame(['Shirts and more', 'Kade 5'], [$body['from_address']['company_name'], $body['from_address']['address_line_1']]);
        self::assertSame('postnl:standard', $body['ship_with']['properties']['shipping_option_code']);
        self::assertSame([[
            'weight' => [
                'value' => '1.000',
                'unit' => 'kg',
            ],
        ]], $body['parcels']);
        self::assertSame([
            'value' => '20.00',
            'currency' => 'EUR',
        ], $body['total_order_price']);
        self::assertSame(['https://tracking.example/3SABC', ParcelState::Announced], $this->parcel($order));

        $this->webhook('Delivered', 1_830_000_000_000);
        self::assertResponseStatusCodeSame(204);
        self::assertSame(['https://tracking.example/3SABC', ParcelState::Delivered], $this->parcel($order));
        $this->webhook('Parcel en route', 1_820_000_000_000);
        self::assertSame(ParcelState::Delivered, $this->parcel($order)[1]);
    }

    public function testAWebhookWithoutTheRightSignatureIsRefused(): void
    {
        $this->client->request('POST', '/_hive/sendcloud', server: [
            'HTTP_SENDCLOUD_SIGNATURE' => 'nonsense',
        ], content: '{}');
        self::assertResponseStatusCodeSame(403);
    }

    public function testWhatGoesWrongIsSaidInWords(): void
    {
        $order = $this->paidOrder();
        $failed = $this->shipment();
        $failed['data']['errors'] = [[
            'status' => '500',
            'code' => 'parcel_announcement_error',
            'detail' => 'The carrier is not there.',
        ]];
        foreach ([
            'it does not accept the API keys.' => new MockResponse('{}', [
                'http_code' => 401,
            ]),
            'Not a valid postal code (to_address/postal_code)' => new JsonMockResponse([
                'errors' => [[
                    'status' => '400',
                    'code' => 'invalid',
                    'detail' => 'Not a valid postal code',
                    'source' => [
                        'pointer' => '/to_address/postal_code',
                    ],
                ]],
            ], [
                'http_code' => 400,
            ]),
            'The carrier is not there.' => new JsonMockResponse($failed, [
                'http_code' => 201,
            ]),
            'it does not answer.' => new MockResponse('', [
                'error' => 'timeout',
            ]),
        ] as $reason => $answer) {
            $this->sendcloudAnswers($answer);
            $this->client->jsonRequest('POST', '/admin/api/hive/shop/orders/' . $order->getSubmission()->getUuid() . '/shipped', []);
            self::assertResponseStatusCodeSame(422);
            self::assertStringContainsString('Sendcloud gives no label: ' . $reason, stripslashes((string) $this->client->getResponse()->getContent()));
        }
    }

    public function testAParcelThatWasCalledOffGetsANewLabel(): void
    {
        $cancelled = $this->shipment();
        $cancelled['data']['parcels'][0]['status']['code'] = 'CANCELLED';
        $order = $this->paidOrder();
        $this->sendcloudAnswers(new JsonMockResponse($cancelled, [
            'http_code' => 409,
        ]), new JsonMockResponse($this->shipment(), [
            'http_code' => 201,
        ]));
        $this->client->jsonRequest('POST', '/admin/api/hive/shop/orders/' . $order->getSubmission()->getUuid() . '/shipped', []);
        self::assertResponseIsSuccessful();
        self::assertStringStartsWith($this->asked[0][2]['external_reference_id'] . '-', $this->asked[1][2]['external_reference_id']);

        $this->sendcloudAnswers(new JsonMockResponse([
            'data' => [
                'status' => 'cancelled',
            ],
        ]));
        $this->client->jsonRequest('POST', '/admin/api/hive/shop/orders/' . $order->getSubmission()->getUuid() . '/open', []);
        self::assertResponseIsSuccessful();
        self::assertSame('/api/v3/shipments/' . self::SHIPMENT . '/cancel', $this->asked[2][1]);
    }

    public function testOptionsAndPickupPointsAreRead(): void
    {
        $sendcloud = self::getContainer()->get('test.sendcloud');
        self::assertInstanceOf(Sendcloud::class, $sendcloud);
        $options = new JsonMockResponse([
            'data' => [[
                'code' => 'postnl:standard',
                'name' => 'PostNL Standard',
                'carrier' => [
                    'code' => 'postnl',
                ],
                'requirements' => [
                    'is_service_point_required' => false,
                ],
            ], [
                'code' => 'postnl:pakjegemak',
                'name' => 'PostNL Service Point',
                'carrier' => [
                    'code' => 'postnl',
                ],
                'requirements' => [
                    'is_service_point_required' => true,
                ],
            ]],
        ]);
        $this->sendcloudAnswers($options, clone $options, new JsonMockResponse([
            'data' => [
                'results' => [[
                    'id' => 2,
                    'name' => 'Far',
                    'address' => [
                        'street' => 'Dam',
                        'house_number' => '9',
                        'city' => 'Amsterdam',
                    ],
                    'distance' => 900,
                ], [
                    'id' => 1,
                    'name' => 'Near',
                    'address' => [
                        'street' => 'Dam',
                        'house_number' => '1',
                        'city' => 'Amsterdam',
                    ],
                    'distance' => 100,
                ]],
            ],
        ]), new MockResponse('', [
            'http_code' => 500,
        ]));
        self::assertSame([['postnl:pakjegemak', true], ['postnl:standard', false]], array_map(static fn (\Yiggle\Hive\Shop\Application\Shipping\ShippingOption $option): array => [$option->code, $option->toPickupPoint], $sendcloud->options()));
        $check = self::getContainer()->get('test.sendcloud_check');
        self::assertInstanceOf(SendcloudCheck::class, $check);
        self::assertSame(CheckStatus::Ok, $check->check()[0]->status);
        $withoutKeys = new SendcloudCheck($sendcloud, new SendcloudClient(new MockHttpClient(), '', ''));
        self::assertStringStartsWith('There are no keys', $withoutKeys->check()[0]->message);

        $points = $sendcloud->pickupPoints('postnl:pakjegemak', new PickupPointSearch('NL', '1012 AB', 'Damrak 1', 'Amsterdam'));
        self::assertSame(['Near, Dam 1, Amsterdam', 'Far, Dam 9, Amsterdam'], array_map(static fn (\Yiggle\Hive\Shop\Application\Shipping\PickupPoint $point): string => $point->text(), $points));
        self::assertSame(['NL', 'Damrak 1, 1012 AB Amsterdam', 'postnl'], [$this->asked[2][2]['country_code'], $this->asked[2][2]['address'], $this->asked[2][2]['carrier_code']]);

        $this->expectException(ShippingFailed::class);
        $sendcloud->pickupPoints('postnl:pakjegemak', new PickupPointSearch('NL', '1012 AB'));
    }

    public function testALabelForTheWayBackIsMadeAndCalledOff(): void
    {
        $sendcloud = self::getContainer()->get('test.sendcloud');
        self::assertInstanceOf(Sendcloud::class, $sendcloud);
        $this->sendcloudAnswers(new JsonMockResponse([
            'data' => [[
                'code' => 'postnl:return',
                'name' => 'PostNL Return',
            ]],
        ]), new JsonMockResponse([
            'return_id' => 1751075,
            'parcel_id' => 67880,
            'multi_collo_ids' => [],
        ], [
            'http_code' => 201,
        ]), new JsonMockResponse([
            'tracking_number' => '3SBACK',
            'tracking_url' => 'https://tracking.example/3SBACK',
            'label' => [
                'normal_printer' => ['https://panel.sendcloud.sc/api/v3/parcels/8/documents/label?paper_size=a4'],
                'label_printer' => 'https://panel.sendcloud.sc/api/v3/parcels/8/documents/label',
            ],
        ]), new MockResponse('%PDF'), new JsonMockResponse([
            'errors' => [[
                'message' => 'Return is not cancellable.',
            ]],
        ], [
            'http_code' => 409,
        ]));

        self::assertSame('postnl:return', $sendcloud->returnOptions()[0]->code);
        self::assertTrue($this->asked[0][2]['functionalities']['returns']);
        $customer = new ShippingAddress('Jan Bakker', 'Damrak 1', '1012 AB', 'Amsterdam', 'NL');
        $shop = new ShippingAddress('Shirts and more', 'Kade 5', '3011 AA', 'Rotterdam', 'NL');
        $label = $sendcloud->returnLabel(new Shipment('a-return', 'postnl:return', $customer, $shop, new ParcelContents('ABCD-2345-R1', 250, [new ShippedGoods('Shirt', 1, 250, new Money(2000, 'EUR'))])));
        self::assertSame(['1751075', '%PDF', 'application/pdf', '3SBACK'], [$label->reference, $label->content, $label->mimeType, $label->trackingNumber]);
        self::assertSame(['/api/v3/returns/announce-synchronously', 'Damrak 1', 'Kade 5', 'postnl:return', 0.25], [$this->asked[1][1], $this->asked[1][2]['from_address']['address_line_1'], $this->asked[1][2]['to_address']['address_line_1'], $this->asked[1][2]['ship_with']['shipping_option_code'], $this->asked[1][2]['weight']['value']]);
        $sendcloud->cancelReturn($label->reference);
        self::assertSame(['PATCH', '/api/v3/returns/1751075/cancel'], \array_slice($this->asked[4], 0, 2));
    }

    /**
     * @return array{data: array<string, mixed>}
     */
    private function shipment(): array
    {
        return [
            'data' => [
                'id' => self::SHIPMENT,
                'errors' => [],
                'parcels' => [[
                    'id' => 420,
                    'status' => [
                        'code' => 'READY_TO_SEND',
                        'message' => 'Ready to send',
                    ],
                    'label_file' => base64_encode('a picture'),
                    'tracking_number' => '3SABC',
                    'tracking_url' => 'https://tracking.example/3SABC',
                ]],
            ],
        ];
    }

    private function sendcloudAnswers(MockResponse ...$answers): void
    {
        $http = self::getContainer()->get(HttpClientInterface::class);
        self::assertInstanceOf(MockHttpClient::class, $http);
        $http->setResponseFactory(function (string $method, string $url, array $options) use (&$answers): MockResponse {
            self::assertContains('Authorization: Basic ' . base64_encode('a-key:a-secret'), $options['headers']);
            $parts = parse_url($url);
            parse_str($parts['query'] ?? '', $query);
            $this->asked[] = [$method, $parts['path'] ?? '', \is_string($options['body'] ?? null) && $options['body'] !== '' ? json_decode($options['body'], true, 512, \JSON_THROW_ON_ERROR) : $query];

            return array_shift($answers) ?? throw new \LogicException('Not expected: ' . $url);
        });
    }

    private function webhook(string $status, int $at): void
    {
        $body = json_encode([
            'action' => 'parcel_status_changed',
            'timestamp' => $at,
            'carrier_status_change_timestamp' => null,
            'parcel' => [
                'id' => 420,
                'shipment_uuid' => self::SHIPMENT,
                'is_return' => false,
                'status' => [
                    'id' => 1,
                    'message' => $status,
                ],
            ],
        ], \JSON_THROW_ON_ERROR);
        $this->client->request('POST', '/_hive/sendcloud', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_SENDCLOUD_SIGNATURE' => hash_hmac('sha256', $body, SendcloudTestKernel::WEBHOOK_KEY),
        ], content: $body);
    }

    private function paidOrder(): Order
    {
        $settings = $this->em->getRepository(ShopSettings::class)->findOneBy([]);
        self::assertInstanceOf(ShopSettings::class, $settings);
        $settings->changeBusiness($settings->business()->withAddress('Shirts and more', 'Kade 5', '3011 AA', 'Rotterdam'));
        $method = new DeliveryMethod(Labels::of([
            'en' => 'PostNL',
        ]), DeliveryWay::Send, 'EUR');
        $method->charge([new DeliveryRate([], 500)], 'EUR');
        $method->shipWith(new ShippingChoice(Sendcloud::NAME, 'postnl:standard'));
        $this->em->persist($method);
        $this->em->flush();
        $this->checkout();
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $this->order($method->getId());
        $this->pay('Paid');

        return $this->onlyOrder();
    }

    /**
     * @return array{string|null, ParcelState|null}
     */
    private function parcel(Order $order): array
    {
        $this->em->clear();
        $deliveries = self::getContainer()->get(DeliveriesInterface::class);
        self::assertInstanceOf(DeliveriesInterface::class, $deliveries);
        $uuid = $order->getSubmission()->getUuid();
        $parcel = $deliveries->ofSubmissions([$uuid])[$uuid]->parcels[0] ?? null;

        return [$parcel?->trackingUrl, $parcel?->state];
    }
}

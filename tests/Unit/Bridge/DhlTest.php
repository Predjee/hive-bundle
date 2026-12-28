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
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\Shipping\ParcelContents;
use Yiggle\Hive\Shop\Application\Shipping\Shipment;
use Yiggle\Hive\Shop\Application\Shipping\ShippedGoods;
use Yiggle\Hive\Shop\Application\Shipping\ShippingAddress;
use Yiggle\Hive\Shop\Application\Shipping\ShippingContact;
use Yiggle\Hive\Shop\Application\Shipping\ShippingFailed;
use Yiggle\Hive\Shop\Application\Shipping\ShippingOption;
use Yiggle\HiveDhl\Dhl;
use Yiggle\HiveDhl\DhlCheck;
use Yiggle\HiveDhl\HiveDhlBundle;

/**
 * Against the answers in DHL's descriptions of Parcel DE Shipping 2.2 and Returns 1.1.
 */
final class DhlTest extends TestCase
{
    private const array CONTRACT = [
        'key' => 'a-key',
        'username' => 'a-user',
        'password' => 'a-password',
        'account_number' => '1234567890',
        'products' => [
            'V01PAK' => '01',
            'V53WPAK' => '02',
        ],
        'return_receivers' => [
            'DE' => 'deu',
        ],
    ];

    /**
     * @var list<array{string, string, array<mixed>, list<string>}> method, address, body and headers
     */
    private array $asked = [];

    public function testAParcelGetsItsLabelAndIsCalledOff(): void
    {
        $dhl = $this->dhl(self::CONTRACT, new JsonMockResponse([
            'status' => [
                'title' => 'OK',
                'statusCode' => 200,
            ],
            'items' => [[
                'shipmentNo' => '0034043333301020000000001',
                'sstatus' => [
                    'title' => 'OK',
                    'statusCode' => 200,
                ],
                'label' => [
                    'b64' => base64_encode('%PDF'),
                    'fileFormat' => 'PDF',
                ],
            ]],
        ]), new JsonMockResponse([
            'items' => [],
        ], [
            'http_code' => 400,
        ]));
        self::assertSame(['V01PAK', 'V53WPAK'], array_map(static fn (ShippingOption $option): string => $option->code, $dhl->options()));

        $label = $dhl->label($this->parcel('V53WPAK'));
        self::assertSame(['0034043333301020000000001', '%PDF', 'application/pdf'], [$label->reference, $label->content, $label->mimeType]);
        self::assertStringEndsWith('piececode=0034043333301020000000001', (string) $label->trackingUrl);
        [$method, $address, $body, $headers] = $this->asked[0];
        self::assertSame(['POST', 'https://api-eu.dhl.com/parcel/de/shipping/v2/orders?docFormat=PDF&printFormat=910-300-700'], [$method, $address]);
        self::assertContains('dhl-api-key: a-key', $headers);
        self::assertContains('Authorization: Basic ' . base64_encode('a-user:a-password'), $headers);
        self::assertSame([
            'product' => 'V53WPAK',
            'billingNumber' => '12345678905302',
            'refNo' => 'ABCD-2345',
            'shipper' => [
                'name1' => 'Hemden GmbH',
                'name2' => 'Versand',
                'addressStreet' => 'Sträßchensweg 10',
                'postalCode' => '53113',
                'city' => 'Bonn',
                'country' => 'DEU',
            ],
            'consignee' => [
                'name1' => 'Jan Bakker',
                'addressStreet' => 'Damrak 1',
                'postalCode' => '1012 AB',
                'city' => 'Amsterdam',
                'country' => 'NLD',
                'email' => 'jan@example.test',
            ],
            'details' => [
                'weight' => [
                    'uom' => 'g',
                    'value' => 250,
                ],
            ],
        ], $body['shipments'][0]);

        // Known no more, or under way: there is nothing to call off.
        $dhl->cancel($label->reference);
        self::assertSame(['DELETE', 'https://api-eu.dhl.com/parcel/de/shipping/v2/orders?profile=STANDARD_GRUPPENPROFIL&shipment=0034043333301020000000001'], \array_slice($this->asked[1], 0, 2));
    }

    public function testACustomerGetsALabelForTheWayBack(): void
    {
        $dhl = $this->dhl(self::CONTRACT, new JsonMockResponse([
            'shipmentNo' => '999990000002',
            'label' => [
                'b64' => base64_encode('%PDF'),
            ],
        ], [
            'http_code' => 201,
        ]));
        self::assertSame('retoure', $dhl->returnOptions()[0]->code);
        self::assertSame('999990000002', $dhl->returnLabel($this->parcel('retoure', 'DE'))->reference);
        self::assertSame('https://api-eu.dhl.com/parcel/de/shipping/returns/v1/orders?labelType=SHIPMENT_LABEL', $this->asked[0][1]);
        self::assertSame(['deu', 'ABCD-2345', 20.0], [$this->asked[0][2]['receiverId'], $this->asked[0][2]['customerReference'], $this->asked[0][2]['itemValue']['value']]);

        $this->expectException(ShippingFailed::class);
        $dhl->returnLabel($this->parcel('retoure', 'FR'));
    }

    public function testWithoutAReceiverThereAreNoReturnLabels(): void
    {
        self::assertSame([], $this->dhl([
            'return_receivers' => [],
        ] + self::CONTRACT)->returnOptions());
    }

    /**
     * @return iterable<string, array{MockResponse}>
     */
    public static function refusals(): iterable
    {
        yield 'it does not accept the API key' => [new JsonMockResponse([
            'title' => 'Unauthorized',
        ], [
            'http_code' => 401,
        ])];
        yield 'Please enter a valid postal code. (consignee.postalCode)' => [new JsonMockResponse([
            'status' => [
                'title' => 'Bad Request',
                'detail' => '1 of 1 shipment was not created.',
            ],
            'items' => [[
                'validationMessages' => [[
                    'property' => 'details.weight',
                    'validationMessage' => 'Is unusual.',
                    'validationState' => 'Warning',
                ], [
                    'property' => 'consignee.postalCode',
                    'validationMessage' => 'Please enter a valid postal code.',
                    'validationState' => 'Error',
                ]],
            ]],
        ], [
            'http_code' => 400,
        ])];
        yield 'Postal code is invalid.' => [new JsonMockResponse([
            'title' => 'Bad Request',
            'detail' => 'Postal code is invalid.',
        ], [
            'http_code' => 400,
        ])];
        yield 'it does not answer' => [new MockResponse('', [
            'error' => 'timeout',
        ])];
        yield 'it does not say which parcel' => [new MockResponse('<html>')];
    }

    #[DataProvider('refusals')]
    public function testWhatGoesWrongIsSaidInWords(MockResponse $answer): void
    {
        try {
            $this->dhl(self::CONTRACT, $answer)->label($this->parcel('V01PAK'));
            self::fail('No label was made.');
        } catch (ShippingFailed $failed) {
            self::assertTrue(str_starts_with($failed->reason(), (string) $this->dataName()), $failed->reason());
        }
    }

    public function testTheSandboxNeedsNothingButAKeyAndIsNeverTheRealDhl(): void
    {
        $dhl = $this->dhl([
            'key' => 'a-key',
            'sandbox' => true,
            // Real ones, left in by mistake.
            'username' => 'a-user',
            'password' => 'a-password',
            'account_number' => '1234567890',
        ], new JsonMockResponse([
            'shipmentNo' => '999990000002',
            'label' => [
                'b64' => base64_encode('%PDF'),
            ],
        ]), new JsonMockResponse([], [
            'http_code' => 404,
        ]));
        $dhl->returnLabel($this->parcel('retoure', 'DE'));
        self::assertStringStartsWith('https://api-sandbox.dhl.com/', $this->asked[0][1]);
        self::assertNotContains('Authorization: Basic ' . base64_encode('a-user:a-password'), $this->asked[0][3]);
        self::assertSame(CheckStatus::Warning, $this->check->check()[0]->status);
    }

    private DhlCheck $check;

    /**
     * @param array<string, mixed> $config
     */
    private function dhl(array $config, MockResponse ...$answers): Dhl
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.build_dir', sys_get_temp_dir());
        $extension = new HiveDhlBundle()->getContainerExtension();
        self::assertNotNull($extension);
        $extension->load([$config], $container);
        $container->register(HttpClientInterface::class)->setSynthetic(true)->setPublic(true);
        $container->getDefinition(Dhl::class)->setPublic(true);
        $container->getDefinition(DhlCheck::class)->setPublic(true);
        $container->compile();
        $container->set(HttpClientInterface::class, new MockHttpClient(function (string $method, string $url, array $options) use (&$answers): MockResponse {
            $this->asked[] = [$method, $url, \is_string($options['body'] ?? null) && $options['body'] !== '' ? json_decode($options['body'], true, 512, \JSON_THROW_ON_ERROR) : [], $options['headers']];

            return array_shift($answers) ?? throw new \LogicException('Not expected: ' . $url);
        }));
        $check = $container->get(DhlCheck::class);
        self::assertInstanceOf(DhlCheck::class, $check);
        $this->check = $check;
        $dhl = $container->get(Dhl::class);
        self::assertInstanceOf(Dhl::class, $dhl);

        return $dhl;
    }

    private function parcel(string $option, string $customersCountry = 'NL'): Shipment
    {
        $shop = new ShippingAddress('Versand', 'Sträßchensweg 10', '53113', 'Bonn', 'DE', new ShippingContact('Hemden GmbH'));
        $customer = new ShippingAddress('Jan Bakker', 'Damrak 1', '1012 AB', 'Amsterdam', $customersCountry, new ShippingContact(email: 'jan@example.test'));
        [$from, $to] = $option === Dhl::RETOURE ? [$customer, $shop] : [$shop, $customer];

        return new Shipment('a-parcel', $option, $from, $to, new ParcelContents('ABCD-2345', 250, [new ShippedGoods('Shirt', 1, 250, new Money(2000, 'EUR'))]));
    }
}

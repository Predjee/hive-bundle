<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\WooCommerce;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Yiggle\Hive\Picking\Application\Orders\GoodsToPick;
use Yiggle\Hive\Picking\Application\Orders\OrdersOutOfReach;
use Yiggle\Hive\Picking\Application\Orders\PackedBox;
use Yiggle\HiveWooCommerce\Client\WooCommerceClient;
use Yiggle\HiveWooCommerce\Picking\ReadOrder;
use Yiggle\HiveWooCommerce\Picking\WooCommerceOrdersToPick;

final class WooCommerceOrdersToPickTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $asked = [];

    public function testAnOrderWithoutWhatWasPaidBack(): void
    {
        [$order] = $this->orders([self::row(), self::row([
            'id' => 6,
            'meta_data' => [[
                'key' => 'hive_order',
                'value' => 'ours',
            ]],
        ])], [[
            'line_items' => [[
                'quantity' => -1,
                'meta_data' => [[
                    'key' => '_refunded_item_id',
                    'value' => '11',
                ]],
            ]],
        ]])->waiting(200);

        self::assertSame(['5', '1005', '2026-12-01T10:00:00+00:00', 'Flat rate', false], [$order->id, $order->reference, $order->placedAt->format(\DATE_ATOM), $order->to->method, $order->to->isCollected]);
        self::assertSame(['Ann Bee', 'Main Street 1', 'SW1 London', 'GB'], $order->to->address);
        self::assertSame([['11', 2, 'TS-1', 'Text: Happy birthday', '871', 'https://woo.test/s.jpg'], ['12', 1, null, null, null, null]], array_map(static fn (GoodsToPick $goods): array => [$goods->lineId, $goods->units, $goods->clues->articleNumber, $goods->customerText, $goods->clues->barcode, $goods->clues->picture], $order->goods));
    }

    public function testAPackedOrderIsCompletedWithItsLink(): void
    {
        $this->orders()->send('5', new PackedBox([
            '11' => 2,
        ], true, 'https://post.test/5'));

        self::assertSame(['POST orders/5/notes {"note":"https:\/\/post.test\/5","customer_note":true}', 'PUT orders/5 {"status":"completed"}'], $this->asked);
    }

    public function testAnOrderGoesInOnePiece(): void
    {
        $this->expectExceptionMessage('in one go');
        $this->orders()->send('5', new PackedBox([
            '11' => 1,
        ], false));
    }

    public function testNoAnswerIsNotAnEmptyShop(): void
    {
        $shop = new WooCommerceClient(new MockHttpClient(new MockResponse('', [
            'error' => 'timeout',
        ])), 'https://woo.test', 'key', 'secret');

        $this->expectException(OrdersOutOfReach::class);
        new WooCommerceOrdersToPick($shop, new ReadOrder($shop), new ArrayAdapter())->waiting(10);
    }

    /**
     * @param list<array<string, mixed>> $orders
     * @param list<array<string, mixed>> $refunds
     */
    private function orders(array $orders = [], array $refunds = []): WooCommerceOrdersToPick
    {
        $shop = new WooCommerceClient(new MockHttpClient(function (string $method, string $url, array $options) use ($orders, $refunds): MockResponse {
            $path = substr((string) parse_url($url, \PHP_URL_PATH), \strlen('/wp-json/wc/v3/'));
            if ($method !== 'GET') {
                $this->asked[] = $method . ' ' . $path . ' ' . $options['body'];
            }

            return new MockResponse((string) json_encode(str_ends_with($path, '/refunds') ? $refunds : ($method === 'GET' ? $orders : [
                'id' => 5,
            ])));
        }), 'https://woo.test', 'key', 'secret');

        return new WooCommerceOrdersToPick($shop, new ReadOrder($shop), new ArrayAdapter());
    }

    /**
     * @param array<string, mixed> $change
     *
     * @return array<string, mixed>
     */
    private static function row(array $change = []): array
    {
        return [
            ...[
                'id' => 5,
                'number' => '1005',
                'date_created_gmt' => '2026-12-01T10:00:00',
                'meta_data' => [],
                'billing' => [
                    'first_name' => 'Payer',
                    'address_1' => 'Elsewhere',
                ],
                'shipping' => [
                    'first_name' => 'Ann',
                    'last_name' => 'Bee',
                    'address_1' => 'Main Street 1',
                    'postcode' => 'SW1',
                    'city' => 'London',
                    'country' => 'GB',
                ],
                'shipping_lines' => [[
                    'method_title' => 'Flat rate',
                    'method_id' => 'flat_rate',
                ]],
                'refunds' => [[
                    'id' => 9,
                ]],
                'line_items' => [
                    [
                        'id' => 11,
                        'name' => 'Shirt - M',
                        'quantity' => 3,
                        'sku' => 'TS-1',
                        'global_unique_id' => '871',
                        'image' => [
                            'src' => 'https://woo.test/s.jpg',
                        ],
                        'meta_data' => [
                            [
                                'key' => 'pa_size',
                                'display_key' => 'Size',
                                'display_value' => 'M',
                            ],
                            [
                                'key' => '_hidden',
                                'display_value' => 'x',
                            ],
                            [
                                'key' => 'Text',
                                'display_key' => 'Text',
                                'display_value' => '<p>Happy birthday</p>',
                            ],
                        ],
                    ],
                    [
                        'id' => 12,
                        'name' => 'Sticker',
                        'quantity' => 1,
                        'sku' => '',
                    ],
                ],
            ],
            ...$change,
        ];
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\HttpClient;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Discount\Domain\Model\DiscountConditions;
use Yiggle\Hive\Ordering\Application\Connection\ConnectedOrdersInterface;
use Yiggle\Hive\Ordering\Application\Connection\OrderRefused;
use Yiggle\Hive\Ordering\Application\Connection\OutgoingBuyer;
use Yiggle\Hive\Ordering\Application\Connection\OutgoingOrder;
use Yiggle\Hive\Ordering\Application\Handover\OutgoingOrders;
use Yiggle\Hive\Ordering\Domain\Model\DeliveryAddress;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Infrastructure\Fake\FakePaymentProvider;
use Yiggle\Hive\Picking\Application\Orders\PackedBox;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Domain\DeliveryRate;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Tests\Kernel\WooCommerceTestKernel;
use Yiggle\HiveWooCommerce\Client\WooCommerceClient;
use Yiggle\HiveWooCommerce\Feed\WooCommerceFeed;
use Yiggle\HiveWooCommerce\Order\WooCommerceOrders;
use Yiggle\HiveWooCommerce\Picking\ReadOrder;
use Yiggle\HiveWooCommerce\Picking\WooCommerceOrdersToPick;
use Yiggle\HiveWooCommerce\WooCommerceCheck;

/**
 * Against a real WooCommerce: `packages/hive-woocommerce/tests/woocommerce.sh` starts one and says what to set.
 */
#[Group('woocommerce')]
final class WooCommerceFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    private WooCommerceClient $woo;

    /**
     * @var array<string, int>
     */
    private array $ids = [];

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        if (! \is_string($_SERVER['HIVE_TEST_WOO_URL'] ?? null)) {
            self::markTestSkipped('Set HIVE_TEST_WOO_URL, HIVE_TEST_WOO_KEY and HIVE_TEST_WOO_SECRET.');
        }
    }

    /**
     * After the shop itself is set up.
     */
    #[Before(-1)]
    protected function openWooCommerce(): void
    {
        $this->woo = new WooCommerceClient(HttpClient::create([
            'headers' => [
                'X-Forwarded-Proto' => 'https',
            ],
        ]), $_SERVER['HIVE_TEST_WOO_URL'], $_SERVER['HIVE_TEST_WOO_KEY'], $_SERVER['HIVE_TEST_WOO_SECRET']);
        $this->taxes('no');
        $this->stockTheShelves();
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return WooCommerceTestKernel::class;
    }

    public function testStockAndPricesComeInAndAnOrderGoesOut(): void
    {
        $reports = $this->feed()->run();
        self::assertSame([2, 2], [$reports['stock']->changed, $reports['prices']->changed]);
        self::assertSame(5, $this->onHand());

        $this->buy(2);
        $order = $this->inWooCommerce();
        self::assertSame(['processing', '39.00', 'EUR', 'jan@example.test', 'Damrak 1'], [$order['status'], $order['total'], $order['currency'], $order['billing']['email'], $order['shipping']['address_1']]);
        self::assertSame([['TS-0', 2]], array_map(static fn (array $line): array => [$line['sku'], $line['quantity']], $order['line_items']));
        self::assertSame(3, $this->stockThere(), 'WooCommerce lowered its own stock.');
        self::assertSame(3, $this->onHand());
        $this->feed()->run();
        self::assertSame(3, $this->onHand(), 'What was sold is taken off once.');
    }

    public function testALostAnswerMakesNoSecondOrderAndARefundIsBookedOnce(): void
    {
        $this->feed()->run();
        $this->buy(1);
        $first = $this->inWooCommerce();
        self::assertSame((string) $first['id'], $this->tell(null, 0));

        $this->tell((string) $first['id'], 500);
        $this->tell((string) $first['id'], 500);
        self::assertSame(['-5.00'], array_column($this->inWooCommerce()['refunds'], 'total'));
        $this->tell((string) $first['id'], 1950);
        self::assertSame('refunded', $this->inWooCommerce()['status']);
    }

    public function testVatIsWorkedOutThereAndADifferenceIsTold(): void
    {
        $this->feed()->run();
        $this->taxes('yes');
        $this->rate('21');
        $this->buy(1);
        $order = $this->inWooCommerce();
        self::assertSame(['19.50', '3.38'], [$order['total'], $order['total_tax']]);

        $this->rate('9');
        $this->client->getCookieJar()->clear();
        $this->em->clear();
        $placed = $this->em->getRepository(Order::class)->findAll()[0];
        $this->expectException(OrderRefused::class);
        $this->expectExceptionMessage('Check the tax rates in WooCommerce');
        $this->orders()->tell(new OutgoingOrder($placed, new OutgoingBuyer(name: 'Another', email: \sprintf('another%d@example.test', random_int(1, 1_000_000))), new Money(0, 'EUR')), null);
    }

    public function testDeliveryAndDiscountAddUpToWhatWasPaidWithTaxesOn(): void
    {
        $this->feed()->run();
        $this->taxes('yes');
        $this->rate('21');
        $this->em->persist(new DiscountCode()->changeCode('TEN')->changeValue(10)->changeConditions(new DiscountConditions(coversSurcharges: false)));
        $method = new DeliveryMethod(Labels::of([
            'en' => 'By post',
        ]), DeliveryWay::Send, 'EUR');
        $method->charge([new DeliveryRate([], 495)], 'EUR');
        $this->em->persist($method);
        $this->em->flush();
        $this->checkout(new PaymentSettings(PaymentMode::Online, FakePaymentProvider::ALIAS)->withDiscountCodesEnabled(true));
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $this->step('order', '[finish]', [
            'terms' => '1',
            'delivery' => $method->getId(),
            'fw:discount_code' => 'TEN',
        ]);
        $this->payUrl = (string) $this->client->getResponse()->headers->get('Location');
        $this->pay('Paid');
        self::assertSame(2250, $this->onlyOrder()->getTotal()->minor);
        $order = $this->inWooCommerce();
        self::assertSame(['22.50', '3.90', 2], [$order['total'], $order['total_tax'], \count($order['fee_lines'])]);

        // WooCommerce works out the VAT again when an address changes.
        $this->onlyOrder()->deliverTo(new DeliveryAddress('Jan Bakker', 'Markt 2', '3511 AA', 'Utrecht', 'NL'));
        $this->em->flush();
        $this->tell((string) $order['id'], 0);
        $corrected = $this->inWooCommerce();
        self::assertSame(['Markt 2', '22.50', '3.90'], [$corrected['shipping']['address_1'], $corrected['total'], $corrected['total_tax']]);

        $this->tell((string) $order['id'], 2250);
        self::assertSame('refunded', $this->inWooCommerce()['status']);
    }

    public function testCompletedThereIsSentHereAndOnlyASignedMessageCounts(): void
    {
        $this->feed()->run();
        $this->buy(1);
        $id = $this->inWooCommerce()['id'];
        $this->webhook('order', $id, 'wrong');
        self::assertResponseStatusCodeSame(403);
        $this->webhook('order', $id);
        self::assertResponseStatusCodeSame(204);
        self::assertSame(FulfilmentState::Open, $this->fulfilment());

        $this->woo->put('orders/' . $id, [
            'status' => 'completed',
            'meta_data' => [[
                'key' => '_wc_shipment_tracking_items',
                'value' => [[
                    'custom_tracking_link' => 'https://parcel.example.test/1',
                ]],
            ]],
        ]);
        $this->webhook('order', $id);
        self::assertSame(FulfilmentState::Sent, $this->fulfilment());

        $this->woo->put('products/' . $this->ids['TS'] . '/variations/' . $this->ids['TS-0'], [
            'stock_quantity' => 9,
        ]);
        $this->webhook('product', $this->ids['TS']);
        self::assertSame(9, $this->onHand());
    }

    public function testAnArticleItDoesNotHaveIsRefusedByName(): void
    {
        $this->woo->put('products/' . $this->ids['TS'] . '/variations/' . $this->ids['TS-0'], [
            'sku' => 'TS-0-old',
        ]);
        $this->buy(1);
        $this->expectExceptionMessage('WooCommerce has no product with SKU TS-0.');
        $this->tell(null, 0);
    }

    public function testTheCheckWantsHttps(): void
    {
        $check = self::getContainer()->get('test.woocommerce_check');
        self::assertInstanceOf(WooCommerceCheck::class, $check);
        self::assertStringContainsString('no https', $check->check()[0]->message);
    }

    private function buy(int $units): void
    {
        $this->checkout();
        $this->fillCart($units);
        $this->toCheckout();
        $this->customer();
        $this->order();
        $this->pay('Paid');
    }

    private function tell(?string $reference, int $refunded): ?string
    {
        $order = $this->onlyOrder();

        $outgoing = self::getContainer()->get('test.outgoing_orders');
        self::assertInstanceOf(OutgoingOrders::class, $outgoing);

        return $this->orders()->tell(new OutgoingOrder($order, $outgoing->of($order)->buyer, new Money($refunded, 'EUR')), $reference)->reference;
    }

    private function orders(): ConnectedOrdersInterface
    {
        $orders = self::getContainer()->get('test.woocommerce_orders');
        self::assertInstanceOf(WooCommerceOrders::class, $orders);

        return $orders;
    }

    private function feed(): WooCommerceFeed
    {
        $feed = self::getContainer()->get('test.woocommerce_feed');
        self::assertInstanceOf(WooCommerceFeed::class, $feed);

        return $feed;
    }

    private function onHand(): ?int
    {
        $this->em->clear();
        $stock = self::getContainer()->get('test.' . StockInterface::class);
        self::assertInstanceOf(StockInterface::class, $stock);

        return $stock->onHand($this->small);
    }

    private function fulfilment(): ?FulfilmentState
    {
        $this->em->clear();
        $fulfilments = self::getContainer()->get('test.' . FulfilmentRepositoryInterface::class);
        self::assertInstanceOf(FulfilmentRepositoryInterface::class, $fulfilments);

        return $fulfilments->ofOrder($this->onlyOrder()->getId())?->getState();
    }

    private function webhook(string $resource, int $id, string $secret = WooCommerceTestKernel::WEBHOOK_SECRET): void
    {
        $body = json_encode([
            'id' => $id,
        ], \JSON_THROW_ON_ERROR);
        $this->client->request('POST', '/_hive/woocommerce', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WC_WEBHOOK_RESOURCE' => $resource,
            'HTTP_X_WC_WEBHOOK_SIGNATURE' => base64_encode(hash_hmac('sha256', $body, $secret, true)),
        ], content: $body);
    }

    /**
     * @return array<string, mixed>
     */
    private function inWooCommerce(): array
    {
        $orderId = $this->onlyOrder()->getId();
        $made = array_values(array_filter($this->woo->get('orders', [
            'per_page' => 20,
        ]), static fn (array $order): bool => \in_array($orderId, array_column($order['meta_data'], 'value'), true)));
        self::assertCount(1, $made);

        return $made[0];
    }

    private function stockThere(): int
    {
        return $this->woo->get('products/' . $this->ids['TS'] . '/variations/' . $this->ids['TS-0'])['stock_quantity'];
    }

    /**
     * A T-shirt in two sizes, new for each test.
     */
    public function testItsOwnOrdersArePickedHereAndCompletedThere(): void
    {
        $order = fn (string $status): array => $this->woo->post('orders', [
            'status' => $status,
            'billing' => [
                'first_name' => 'Ann',
                'last_name' => 'Bee',
                'email' => 'ann@example.test',
                'address_1' => 'Main Street 1',
                'city' => 'London',
                'postcode' => 'SW1',
                'country' => 'GB',
            ],
            'line_items' => [[
                'product_id' => $this->ids['TS'],
                'variation_id' => $this->ids['TS-0'],
                'quantity' => 2,
            ]],
            'shipping_lines' => [[
                'method_id' => 'flat_rate',
                'method_title' => 'By bike',
                'total' => '5.00',
            ]],
        ]);
        $order('pending');
        $paid = (string) $order('processing')['id'];
        $source = new WooCommerceOrdersToPick($this->woo, new ReadOrder($this->woo), new ArrayAdapter());

        $waiting = array_column($source->waiting(100), null, 'id');
        self::assertArrayHasKey($paid, $waiting);
        self::assertNotContains('pending', array_map(fn (string $id): string => $this->woo->get('orders/' . $id)['status'], array_map(strval(...), array_keys($waiting))), 'What is not paid does not go out.');
        self::assertSame(['Ann Bee', 'By bike', ['TS-0', 2]], [$waiting[$paid]->to->customer, $waiting[$paid]->to->method, [$waiting[$paid]->goods[0]->clues->articleNumber, $waiting[$paid]->goods[0]->units]]);

        $source->send($paid, new PackedBox([
            $waiting[$paid]->goods[0]->lineId => 2,
        ], true, 'https://post.example.test/1'));
        self::assertSame('completed', $this->woo->get('orders/' . $paid)['status']);
        self::assertContains('https://post.example.test/1', array_column($this->woo->get('orders/' . $paid . '/notes'), 'note'));
        self::assertArrayNotHasKey($paid, array_column($source->waiting(100), null, 'id'));
    }

    private function stockTheShelves(): void
    {
        foreach ($this->woo->all('products') as $old) {
            $this->woo->post('products/batch', [
                'delete' => [$old['id']],
            ]);
        }
        $this->ids['TS'] = $this->woo->post('products', [
            'name' => 'Classic',
            'type' => 'variable',
            'sku' => 'TS',
            'attributes' => [[
                'name' => 'Size',
                'variation' => true,
                'options' => ['S', 'M'],
            ]],
        ])['id'];
        foreach ([['TS-0', '19.50', 5, 'S'], ['TS-1', '25.00', 3, 'M']] as [$sku, $price, $stock, $size]) {
            $this->ids[$sku] = $this->woo->post('products/' . $this->ids['TS'] . '/variations', [
                'sku' => $sku,
                'regular_price' => $price,
                'manage_stock' => true,
                'stock_quantity' => $stock,
                'attributes' => [[
                    'name' => 'Size',
                    'option' => $size,
                ]],
            ])['id'];
        }
    }

    private function taxes(string $on): void
    {
        $this->woo->put('settings/general/woocommerce_calc_taxes', [
            'value' => $on,
        ]);
    }

    private function rate(string $percentage): void
    {
        $rates = $this->woo->get('taxes');
        $rate = [
            'country' => 'NL',
            'rate' => $percentage,
            'name' => 'VAT',
        ];
        $rates === [] ? $this->woo->post('taxes', $rate) : $this->woo->put('taxes/' . $rates[0]['id'], $rate);
    }
}

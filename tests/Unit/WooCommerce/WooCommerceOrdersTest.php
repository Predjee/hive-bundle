<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\WooCommerce;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Ordering\Application\Connection\OutgoingBuyer;
use Yiggle\Hive\Ordering\Application\Connection\OutgoingOrder;
use Yiggle\Hive\Ordering\Domain\Model\DeliveryAddress;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;
use Yiggle\HiveWooCommerce\Client\WooCommerceClient;
use Yiggle\HiveWooCommerce\Order\Articles;
use Yiggle\HiveWooCommerce\Order\OrderPayload;
use Yiggle\HiveWooCommerce\Order\WooCommerceOrders;
use Yiggle\HiveWooCommerce\WooCommerce;

final class WooCommerceOrdersTest extends TestCase
{
    /**
     * @var list<array<string, mixed>>
     */
    private array $changed = [];

    public function testAnAddressCorrectedHereIsCorrectedThereAndNothingElseIsOverwritten(): void
    {
        $order = InvoiceFixtures::order(new Submission(new Form('form'), 'submission'));
        $outgoing = new OutgoingOrder($order, new OutgoingBuyer(name: 'Jan Bakker', email: 'jan@example.test'), new Money(0, 'EUR'));
        $there = [
            'id' => 7,
            'status' => 'on-hold',
            'date_paid' => null,
            'total' => $order->getTotal()->minor / 100,
            'refunds' => [],
            'meta_data' => [[
                'key' => WooCommerce::ADDRESSES_FIELD,
                'value' => new OrderPayload(new Articles($this->shop([])))->addressesMark($outgoing),
            ]],
        ];

        $this->orders($there)->tell($outgoing, '7');
        self::assertSame([], $this->changed, 'What somebody changed there stays.');

        $order->deliverTo(new DeliveryAddress('Jan Bakker', 'Markt 2', '3511 AA', 'Utrecht', 'NL'));
        $this->orders($there)->tell($outgoing, '7');
        self::assertCount(1, $this->changed);
        self::assertSame(['Markt 2', '3511 AA', 'Utrecht'], [$this->changed[0]['shipping']['address_1'], $this->changed[0]['shipping']['postcode'], $this->changed[0]['shipping']['city']]);
        self::assertArrayNotHasKey('status', $this->changed[0]);
    }

    /**
     * @param array<string, mixed> $there
     */
    private function orders(array $there): WooCommerceOrders
    {
        $shop = $this->shop($there);

        return new WooCommerceOrders($shop, new OrderPayload(new Articles($shop)));
    }

    /**
     * @param array<string, mixed> $there
     */
    private function shop(array $there): WooCommerceClient
    {
        return new WooCommerceClient(new MockHttpClient(function (string $method, string $url, array $options) use ($there): MockResponse {
            if ($method === 'PUT') {
                /** @var array<string, mixed> $change */
                $change = json_decode((string) $options['body'], true, flags: \JSON_THROW_ON_ERROR);
                $this->changed[] = $change;
            }

            return new MockResponse(json_encode($there, \JSON_THROW_ON_ERROR));
        }), 'https://woo.test', 'key', 'secret');
    }
}

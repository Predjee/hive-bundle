<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\WooCommerce;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Catalog\Application\Feed\StockFeedInterface;
use Yiggle\Hive\Ordering\Application\Connection\OrdersElsewhereInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderHandlingInterface;
use Yiggle\Hive\Shop\Application\Price\PriceFeedInterface;
use Yiggle\HiveWooCommerce\Client\WooCommerceClient;
use Yiggle\HiveWooCommerce\Feed\WooCommerceFeed;
use Yiggle\HiveWooCommerce\Feed\WooCommerceNumbers;
use Yiggle\HiveWooCommerce\Webhook\WebhookController;

final class WooCommerceFeedTest extends TestCase
{
    #[TestWith(['EUR', 1950])]
    #[TestWith(['JPY', 20])]
    public function testAPriceIsInTheCurrencyOfTheShop(string $currency, int $minor): void
    {
        $prices = new WooCommerceNumbers(self::shop([]), $currency)->prices([[
            'sku' => 'TS-0',
            'price' => '19.50',
        ]]);

        self::assertSame([
            'TS-0' => $minor,
        ], $prices);
    }

    /**
     * WooCommerce switches a webhook off after five errors in a row.
     */
    public function testAMessageAboutAProductThatIsGoneIsNoError(): void
    {
        $shop = self::shop([
            'message' => 'Invalid ID.',
        ], 404);
        $stock = $this->createMock(StockFeedInterface::class);
        $stock->expects(self::never())->method('recount');
        $feed = new WooCommerceFeed(new WooCommerceNumbers($shop, 'EUR'), $stock, self::createStub(PriceFeedInterface::class), new MockClock(), true, true);
        $webhook = new WebhookController($shop, $feed, self::createStub(OrdersElsewhereInterface::class), self::createStub(OrderHandlingInterface::class), new MockClock(), 'secret');
        $request = Request::create('/', 'POST', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WC_WEBHOOK_RESOURCE' => 'product',
            'HTTP_X_WC_WEBHOOK_SIGNATURE' => base64_encode(hash_hmac('sha256', '{"id":7}', 'secret', true)),
        ], content: '{"id":7}');

        self::assertSame(204, $webhook($request)->getStatusCode());
    }

    /**
     * @param array<string, mixed> $answer
     */
    private static function shop(array $answer, int $status = 200): WooCommerceClient
    {
        return new WooCommerceClient(new MockHttpClient(new MockResponse(json_encode($answer, \JSON_THROW_ON_ERROR), [
            'http_code' => $status,
        ])), 'https://woo.test', 'key', 'secret');
    }
}

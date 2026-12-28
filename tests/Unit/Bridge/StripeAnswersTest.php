<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Bridge;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Yiggle\HiveStripe\Chargebacks;
use Yiggle\HiveStripe\Client\StripeClient;
use Yiggle\HiveStripe\Client\StripeRefusal;
use Yiggle\HiveStripe\Webhook\Sessions;

/**
 * Against `stripe/stripe-mock`, which refuses what the API of Stripe does not know: `docker run -p 12111:12111 stripe/stripe-mock`.
 */
#[Group('stripe')]
final class StripeAnswersTest extends TestCase
{
    private StripeClient $stripe;

    #[\Override]
    protected function setUp(): void
    {
        $address = $_SERVER['HIVE_TEST_STRIPE_URL'] ?? null;
        if (! \is_string($address)) {
            self::markTestSkipped('Set HIVE_TEST_STRIPE_URL to the address of a stripe-mock.');
        }
        $real = HttpClient::create();
        $this->stripe = new StripeClient(new MockHttpClient(static function (string $method, string $url, array $options) use ($real, $address): MockResponse {
            $response = $real->request($method, str_replace('https://api.stripe.com', $address, $url), [
                'headers' => $options['headers'],
                'body' => $options['body'] ?? '',
            ]);

            return new MockResponse($response->getContent(false), [
                'http_code' => $response->getStatusCode(),
            ]);
        }), 'sk_test_123');
    }

    public function testEveryRequestIsOneThatStripeKnows(): void
    {
        $session = $this->stripe->post('checkout/sessions', [
            'mode' => 'payment',
            'success_url' => 'https://example.test/thanks',
            'cancel_url' => 'https://example.test/back',
            'client_reference_id' => 'a-submission',
            'locale' => 'nl',
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'eur',
                    'unit_amount' => 2000,
                    'product_data' => [
                        'name' => 'An order',
                    ],
                ],
            ]],
            'payment_intent_data' => [
                'description' => 'An order',
                'metadata' => [
                    'submission' => 'a-submission',
                ],
            ],
        ]);
        self::assertSame(['checkout.session', 'open'], [$session['object'], $session['status']]);
        self::assertIsArray($this->stripe->get('checkout/sessions/cs_1', [
            'expand' => ['payment_intent.latest_charge'],
        ])['payment_intent']);
        self::assertSame('checkout.session', $this->stripe->post('checkout/sessions/cs_1', [
            'metadata' => [
                'hive_cancelled' => '1',
            ],
        ])['object']);
        self::assertSame('checkout.session', $this->stripe->post('checkout/sessions/cs_1/expire')['object']);
        self::assertSame('refund', $this->stripe->post('refunds', [
            'payment_intent' => 'pi_1',
            'amount' => 500,
        ], 'a-key')['object']);
        self::assertSame('refund', $this->stripe->get('refunds/re_1')['object']);
        self::assertGreaterThanOrEqual(0, new Chargebacks($this->stripe, new NullLogger())->of('ch_1', 'USD'));
        self::assertIsString(new Sessions($this->stripe)->in([
            'data' => [
                'object' => [
                    'object' => 'charge',
                    'payment_intent' => 'pi_1',
                ],
            ],
        ]));
    }

    public function testWhatStripeDoesNotKnowIsRefused(): void
    {
        $this->expectException(StripeRefusal::class);
        $this->stripe->post('checkout/sessions', [
            'nonsense' => 'yes',
        ]);
    }
}

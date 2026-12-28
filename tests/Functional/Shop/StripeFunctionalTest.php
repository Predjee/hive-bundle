<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Tests\Kernel\StripeTestKernel;
use Yiggle\HiveStripe\Stripe;
use Yiggle\HiveStripe\StripeCheck;

/**
 * Against the answers in the API reference of Stripe.
 */
final class StripeFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    private const string SESSION = 'cs_test_a1';

    private const string INTENT = 'pi_1';

    /**
     * @var list<array{string, string, array<mixed>}> method, path and fields
     */
    private array $asked = [];

    /**
     * @var list<string> paths the key has no right to
     */
    private array $refused = [];

    /**
     * @var array<string, array<mixed>> the fields each idempotency key came with
     */
    private array $keys = [];

    /**
     * What Stripe has of the payment.
     *
     * @var array<string, mixed>
     */
    private array $session = [];

    #[\Override]
    protected static function getKernelClass(): string
    {
        return StripeTestKernel::class;
    }

    public function testAnOrderIsPaidOnThePageOfStripe(): void
    {
        $this->orderWithStripe();
        self::assertSame('https://checkout.stripe.com/c/pay/' . self::SESSION, $this->payUrl);
        [$method, $path, $fields] = $this->asked[0];
        self::assertSame(['POST', '/v1/checkout/sessions'], [$method, $path]);
        self::assertSame('jan@example.test', $fields['customer_email']);
        self::assertSame(['eur', '2000', 'en', 'payment'], [$fields['line_items'][0]['price_data']['currency'], $fields['line_items'][0]['price_data']['unit_amount'], $fields['locale'], $fields['mode']]);

        $this->client->request('GET', $fields['success_url']);
        self::assertSame(PaymentStatus::Open, $this->paymentStatus());

        $this->stripeHas('complete', 'paid', 'succeeded');
        $this->event('checkout.session.completed', [
            'object' => 'checkout.session',
            'id' => self::SESSION,
        ]);
        self::assertResponseStatusCodeSame(204);
        self::assertSame(PaymentStatus::Completed, $this->paymentStatus());
        self::assertNotNull($this->onlyOrder()->getPaidAt());
    }

    public function testWhoGoesBackCanTryAgain(): void
    {
        $this->expectLoggedErrors('/NotFoundHttpException/');
        $this->orderWithStripe();
        $cancelUrl = $this->asked[0][2]['cancel_url'];
        $this->client->request('GET', str_replace('to=', 'to=https%3A%2F%2Fevil.example', $cancelUrl));
        self::assertResponseStatusCodeSame(404);
        self::assertSame(['open', PaymentStatus::Open], [$this->session['status'], $this->paymentStatus()]);

        $this->client->request('GET', $cancelUrl);
        self::assertResponseRedirects($this->asked[0][2]['success_url']);
        $this->client->followRedirect();
        self::assertSame(['expired', PaymentStatus::Cancelled], [$this->session['status'], $this->paymentStatus()]);
        $this->client->followRedirect();
        self::assertSelectorExists('button[name="hive_retry"]');
    }

    public function testADirectDebitThatFailsAfterDaysIsNotPaid(): void
    {
        $this->orderWithStripe();
        $session = [
            'object' => 'checkout.session',
            'id' => self::SESSION,
        ];
        $this->stripeHas('complete', 'unpaid', 'processing');
        $this->event('checkout.session.completed', $session);
        self::assertSame(PaymentStatus::Pending, $this->paymentStatus());

        $this->stripeHas('complete', 'unpaid', 'requires_payment_method');
        $this->event('checkout.session.async_payment_failed', $session);
        self::assertSame(PaymentStatus::Failed, $this->paymentStatus());
    }

    public function testMoneyThatWentBackIsKnown(): void
    {
        $this->orderWithStripe();
        $this->stripeHas('complete', 'paid', 'succeeded');
        $this->event('checkout.session.completed', [
            'object' => 'checkout.session',
            'id' => self::SESSION,
        ]);
        $this->stripeHas('complete', 'paid', 'succeeded', [
            'disputed' => true,
        ]);
        $this->event('charge.dispute.created', [
            'object' => 'dispute',
            'id' => 'dp_1',
            'payment_intent' => self::INTENT,
        ]);
        $reported = $this->stripe()->fetchPayment(self::SESSION);
        self::assertSame([PaymentStatus::Completed, 0, 2000], [$reported->status, $reported->refundedMinor, $reported->chargedBackMinor]);
        self::assertSame(PaymentStatus::ChargedBack, $this->paymentStatus());

        $this->stripeHas('complete', 'paid', 'succeeded', [
            'amount_refunded' => 500,
        ]);
        $reported = $this->stripe()->fetchPayment(self::SESSION);
        self::assertSame([PaymentStatus::Completed, 500, 0], [$reported->status, $reported->refundedMinor, $reported->chargedBackMinor]);
    }

    public function testARefundIsSentOnceHoweverOftenItIsTried(): void
    {
        $this->orderWithStripe();
        $this->stripeHas('complete', 'paid', 'succeeded');
        $refund = $this->stripe()->refund($this->payment(), new Money(500, 'EUR'), 'refund-1');
        self::assertSame(['re_1', RefundStatus::Pending], [$refund->reference, $refund->status]);
        $asked = array_last($this->asked);
        self::assertNotNull($asked);
        self::assertSame([
            'payment_intent' => self::INTENT,
            'amount' => '500',
            'key' => 'refund-1',
        ], $asked[2]);
        self::assertSame(RefundStatus::Refunded, $this->stripe()->fetchRefundStatus($this->payment(), 're_1'));
    }

    public function testOnlyStripeIsBelieved(): void
    {
        $this->orderWithStripe();
        $asked = \count($this->asked);
        foreach (['', 't=1,v1=nonsense', 't=' . (time() - 3600) . ',v1=' . hash_hmac('sha256', (time() - 3600) . '.{}', StripeTestKernel::WEBHOOK_SECRET)] as $signature) {
            $this->client->request('POST', '/_hive/stripe', server: [
                'HTTP_STRIPE_SIGNATURE' => $signature,
            ], content: '{}');
            self::assertResponseStatusCodeSame(403);
        }
        self::assertCount($asked, $this->asked);
    }

    /**
     * The address to return to is signed anew each time, and Stripe refuses a known key with other fields.
     */
    public function testAPaymentThatStoppedHalfwayStartsAgain(): void
    {
        $this->orderWithStripe();

        self::assertNotNull($this->stripe()->startPayment($this->payment()));
    }

    public function testMoneyIsKnownWhenTheKeyMayNotReadDisputes(): void
    {
        $this->expectLoggedErrors('/does not tell about a disputed payment/');
        $this->orderWithStripe();
        $this->stripeHas('complete', 'paid', 'succeeded', [
            'disputed' => true,
        ]);
        $this->refused[] = '/v1/disputes';
        $this->event('checkout.session.completed', [
            'object' => 'checkout.session',
            'id' => self::SESSION,
        ]);

        self::assertSame(PaymentStatus::Completed, $this->paymentStatus());
    }

    public function testTheCheckSaysWhatIsWrong(): void
    {
        $check = self::getContainer()->get('test.stripe_check');
        self::assertInstanceOf(StripeCheck::class, $check);
        $this->stripeAnswers();
        self::assertSame(CheckStatus::Ok, $check->check()[0]->status);

        $this->refused[] = '/v1/disputes';
        self::assertSame(CheckStatus::Warning, $check->check()[0]->status);

        $http = self::getContainer()->get(HttpClientInterface::class);
        self::assertInstanceOf(MockHttpClient::class, $http);
        $http->setResponseFactory([new JsonMockResponse([
            'error' => [
                'message' => 'Invalid API Key provided',
            ],
        ], [
            'http_code' => 401,
        ])]);
        self::assertStringContainsString('Invalid API Key provided', $check->check()[0]->message);
    }

    private function orderWithStripe(): void
    {
        $this->stripeHas('open', 'unpaid');
        $this->stripeAnswers();
        $this->checkout(new PaymentSettings(PaymentMode::Online, Stripe::ALIAS));
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $this->order();
    }

    /**
     * @param array<string, mixed> $charge
     */
    private function stripeHas(string $status, string $paid, ?string $intent = null, array $charge = []): void
    {
        $this->session = [
            'object' => 'checkout.session',
            'id' => self::SESSION,
            'url' => $status === 'open' ? 'https://checkout.stripe.com/c/pay/' . self::SESSION : null,
            'status' => $status,
            'payment_status' => $paid,
            'metadata' => [],
            'payment_intent' => $intent === null ? null : [
                'object' => 'payment_intent',
                'id' => self::INTENT,
                'status' => $intent,
                'latest_charge' => $intent === 'succeeded' ? $charge + [
                    'id' => 'ch_1',
                    'currency' => 'eur',
                    'amount' => 2000,
                    'amount_refunded' => 0,
                    'refunded' => false,
                    'disputed' => false,
                ] : null,
            ],
        ];
    }

    private function stripeAnswers(): void
    {
        $http = self::getContainer()->get(HttpClientInterface::class);
        self::assertInstanceOf(MockHttpClient::class, $http);
        $http->setResponseFactory(function (string $method, string $url, array $options): MockResponse {
            self::assertContains('Authorization: Bearer a-key', $options['headers']);
            $parts = parse_url($url);
            $path = $parts['path'] ?? '';
            parse_str(\is_string($options['body'] ?? null) && $options['body'] !== '' ? $options['body'] : $parts['query'] ?? '', $fields);
            $headers = \is_array($options['headers']) ? $options['headers'] : [];
            $key = array_find($headers, static fn (string $header): bool => str_starts_with($header, 'Idempotency-Key: '));
            $this->asked[] = [$method, $path, $fields + ($key === null ? [] : [
                'key' => substr($key, 17),
            ])];

            $isAnother = $key !== null && ($this->keys[$key] ??= $fields) !== $fields;

            return $isAnother || \in_array($path, $this->refused, true) ? new JsonMockResponse([
                'error' => [
                    'message' => 'Refused',
                ],
            ], [
                'http_code' => $isAnother ? 400 : 403,
            ]) : new JsonMockResponse($this->answer($method, $path, $fields));
        });
    }

    /**
     * @param array<mixed> $fields
     *
     * @return array<string, mixed>
     */
    private function answer(string $method, string $path, array $fields): array
    {
        $of = '/v1/checkout/sessions/' . self::SESSION;
        if ($method === 'POST' && $path === $of) {
            $this->session['metadata'] = $fields['metadata'] ?? [];
        }
        if ($path === $of . '/expire') {
            $this->session['status'] = 'expired';
        }

        return match ($path) {
            $of => ($fields['expand'] ?? []) === [] && \is_array($this->session['payment_intent']) ? [
                'payment_intent' => $this->session['payment_intent']['id'],
            ] + $this->session : $this->session,
            '/v1/checkout/sessions' => $method === 'POST' ? $this->session : [
                'data' => [$this->session],
            ],
            '/v1/disputes' => [
                'data' => [[
                    'id' => 'dp_1',
                    'amount' => 2000,
                    'currency' => 'eur',
                    'status' => 'needs_response',
                ], [
                    'id' => 'dp_0',
                    'amount' => 100,
                    'currency' => 'eur',
                    'status' => 'won',
                ]],
            ],
            '/v1/refunds' => [
                'id' => 're_1',
                'status' => 'pending',
            ],
            '/v1/refunds/re_1' => [
                'id' => 're_1',
                'status' => 'succeeded',
            ],
            default => $this->session,
        };
    }

    /**
     * @param array<string, mixed> $about
     */
    private function event(string $type, array $about): void
    {
        $body = json_encode([
            'id' => 'evt_1',
            'type' => $type,
            'data' => [
                'object' => $about,
            ],
        ], \JSON_THROW_ON_ERROR);
        $now = time();
        $this->client->request('POST', '/_hive/stripe', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => 't=' . $now . ',v1=' . hash_hmac('sha256', $now . '.' . $body, StripeTestKernel::WEBHOOK_SECRET),
        ], content: $body);
    }

    private function stripe(): Stripe
    {
        $stripe = self::getContainer()->get('test.stripe');
        self::assertInstanceOf(Stripe::class, $stripe);

        return $stripe;
    }

    private function payment(): SubmissionPayment
    {
        $this->em->clear();
        $payment = $this->em->getRepository(SubmissionPayment::class)->findOneBy([]);
        self::assertInstanceOf(SubmissionPayment::class, $payment);

        return $payment;
    }

    private function paymentStatus(): PaymentStatus
    {
        return $this->payment()->getStatus();
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Payment\Infrastructure\Mollie;

use Mollie\Api\Exceptions\ApiException;
use Mollie\Api\Http\Data\Money;
use Mollie\Api\Http\Data\OrderLine as MollieLine;
use Mollie\Api\Http\Requests\CreatePaymentRefundRequest;
use Mollie\Api\Http\Requests\CreatePaymentRequest;
use Mollie\Api\MollieApiClient;
use Mollie\Api\Resources\Payment;
use Mollie\Api\Resources\Refund;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Translation\IdentityTranslator;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Ordering\Domain\Model\BillingDetails;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderBuyer;
use Yiggle\Hive\Ordering\Domain\Model\OrderLine;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineAmounts;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineKind;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineText;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Payment\Application\PaymentDescription;
use Yiggle\Hive\Payment\Application\ProviderPayment;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Payment\Infrastructure\Mollie\MollieMisconfigured;
use Yiggle\Hive\Payment\Infrastructure\Mollie\MollieOrderDetails;
use Yiggle\Hive\Payment\Infrastructure\Mollie\MolliePaymentRequests;
use Yiggle\Hive\Payment\Infrastructure\Mollie\MolliePaymentUrls;
use Yiggle\Hive\Payment\Infrastructure\Mollie\MollieProvider;
use Yiggle\Hive\Shared\Domain\Money\Money as Amount;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shared\Domain\Tax\TaxDecision;
use Yiggle\Hive\Shared\Domain\Tax\TaxJurisdiction;
use Yiggle\Hive\Shared\Domain\Tax\TaxScheme;
use Yiggle\Hive\Submission\Application\Security\ReturnUrlServiceInterface;
use Yiggle\Hive\Submission\Domain\Model\AnswerKeys;
use Yiggle\Hive\Submission\Domain\Model\SearchText;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Ordering\InMemoryShopSettings;

final class MollieProviderTest extends TestCase
{
    #[DataProvider('enabledCases')]
    public function testEnabledFollowsTheRuntimeApiKey(?bool $enabled, ?string $apiKey, bool $expected): void
    {
        $provider = new MollieProvider(
            $this->createStub(MollieApiClient::class),
            new MolliePaymentUrls($this->createStub(UrlGeneratorInterface::class), $this->createStub(ReturnUrlServiceInterface::class)),
            new MolliePaymentRequests(new PaymentDescription(new IdentityTranslator())),
            enabled: $enabled,
            apiKey: $apiKey,
        );

        self::assertSame($expected, $provider->isEnabled());
    }

    /**
     * @return iterable<string, array{?bool, ?string, bool}>
     */
    public static function enabledCases(): iterable
    {
        yield 'auto with key' => [null, 'test_abc', true];
        yield 'auto with empty env' => [null, '', false];
        yield 'auto without key' => [null, null, false];
        yield 'explicitly disabled' => [false, 'test_abc', false];
        yield 'explicitly enabled' => [true, null, true];
    }

    #[DataProvider('statuses')]
    public function testProviderStatusMapping(string $status, ?string $refunded, bool $paid, PaymentStatus $expected): void
    {
        self::assertSame($expected, $this->fetch($status, $paid, $refunded)->status);
    }

    public function testAPartialRefundKeepsThePaymentPaidAndReportsTheAmount(): void
    {
        $reported = $this->fetch('paid', true, '2.50');

        self::assertSame(PaymentStatus::Completed, $reported->effectiveStatus());
        self::assertSame(250, $reported->refundedMinor);
        self::assertSame(0, $reported->chargedBackMinor);
    }

    public function testAChargebackIsReportedOnAPaidPayment(): void
    {
        $reported = $this->fetch('paid', true, null, new Money(currency: 'EUR', value: '10.00'));

        self::assertSame(PaymentStatus::Completed, $reported->status);
        self::assertSame(1000, $reported->chargedBackMinor);
        self::assertSame(PaymentStatus::ChargedBack, $reported->effectiveStatus());
    }

    public function testAnAmountInAnotherCurrencyIsNotThisPayments(): void
    {
        $reported = $this->fetch('paid', true, null, new Money(currency: 'USD', value: '10.00'));

        self::assertSame(0, $reported->chargedBackMinor);
        self::assertSame(PaymentStatus::Completed, $reported->effectiveStatus());
    }

    /**
     * @return iterable<string, array{string, ?string, bool, PaymentStatus}>
     */
    public static function statuses(): iterable
    {
        yield 'paid' => ['paid', null, true, PaymentStatus::Completed];
        yield 'full refund takes priority over paid' => ['paid', '10.00', true, PaymentStatus::Refunded];
        yield 'refund above original amount' => ['paid', '12.00', true, PaymentStatus::Refunded];
        yield 'partial refund' => ['paid', '2.00', true, PaymentStatus::Completed];
        yield 'no refunded amount' => ['paid', '0.00', true, PaymentStatus::Completed];
        yield 'open' => ['open', null, false, PaymentStatus::Open];
        yield 'pending' => ['pending', null, false, PaymentStatus::Pending];
        yield 'cancelled' => ['canceled', null, false, PaymentStatus::Cancelled];
        yield 'failed' => ['failed', null, false, PaymentStatus::Failed];
        yield 'expired' => ['expired', null, false, PaymentStatus::Expired];
        yield 'unrecognized' => ['authorized', null, false, PaymentStatus::Pending];
    }

    public function testApiFailureIsPropagatedInsteadOfReturningFailed(): void
    {
        $client = $this->createStub(MollieApiClient::class);
        $failure = $this->createStub(ApiException::class);
        $client->method('send')->willThrowException($failure);

        try {
            $this->provider($client)->fetchPayment('tr_123');
            self::fail('Expected an exception for an API failure.');
        } catch (\RuntimeException $exception) {
            self::assertSame($failure, $exception->getPrevious());
        }
    }

    public function testLocalhostWebhookWithoutPublicBaseFailsLoudly(): void
    {
        $client = $this->createMock(MollieApiClient::class);
        $client->expects(self::never())->method('send');
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturn('http://localhost/_hive/webhook/mollie');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error')->with(self::stringContains('webhook_url_base'));
        $submission = new Submission(new \Yiggle\Hive\Form\Domain\Model\Form(), 'localhost');
        $submission->price(1000, 'EUR');
        $payment = new SubmissionPayment($submission, 1000, 'EUR', 'mollie');

        $provider = new MollieProvider($client, new MolliePaymentUrls($urlGenerator, $this->createStub(ReturnUrlServiceInterface::class)), new MolliePaymentRequests(new PaymentDescription(new IdentityTranslator())), logger: $logger);

        $this->expectException(MollieMisconfigured::class);
        $this->expectExceptionMessage('webhook_url_base');
        $provider->startPayment($payment);
    }

    public function testARefusedPaymentStartIsLoggedWithItsCause(): void
    {
        $client = $this->createStub(MollieApiClient::class);
        $failure = $this->createStub(ApiException::class);
        $client->method('send')->willThrowException($failure);
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturn('https://shop.example/_hive/webhook/mollie');
        $returnUrls = $this->createStub(ReturnUrlServiceInterface::class);
        $returnUrls->method('buildSignedFinalUrl')->willReturn('https://shop.example/thanks');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error')->with('Mollie refused to start a payment.', self::callback(
            static fn (array $context): bool => $context['exception'] === $failure && $context['submission'] === 'refused',
        ));
        $form = new Form('form');
        $submission = new Submission($form, 'refused');
        $submission->returnTo('https://shop.example/form');

        $provider = new MollieProvider($client, new MolliePaymentUrls($urlGenerator, $returnUrls), new MolliePaymentRequests(new PaymentDescription(new IdentityTranslator())), logger: $logger);

        self::assertNull($provider->startPayment(new SubmissionPayment($submission, 1000, 'EUR', 'mollie')));
    }

    public function testAnOrderIsSentWithItsLinesAndAddressAndWithoutThemWhenMollieRefuses(): void
    {
        $form = new Form('form');
        $step = new Step('step');
        $email = new Field('email');
        $email->rename('email')->changeType('email');
        $step->addStepField(new StepField($step, $email));
        $form->formSteps()->add($step);
        $submission = new Submission($form, 'order');
        $submission->returnTo('https://shop.example/form');
        $submission->recordAnswers([
            'step' => [
                'email' => 'jan@example.test',
            ],
        ], SearchText::none(), AnswerKeys::none());
        $vat = new TaxDecision(TaxCategory::Standard, 210_000, TaxJurisdiction::country('NL'), TaxScheme::Origin);
        $order = new Order($submission, 'EUR', [
            new OrderLine(0, OrderLineKind::Item, new OrderLineText('Shirt'), new OrderLineAmounts(2, 1000, true, 1653, 347, 2000), $vat),
            new OrderLine(1, OrderLineKind::Discount, new OrderLineText('Discount'), new OrderLineAmounts(1, -500, true, -413, -87, -500), $vat),
        ], new \DateTimeImmutable(), new OrderBuyer(billing: new BillingDetails('Jan de Vries', 'Damrak 1', '1012 AB', 'Amsterdam')));
        $orders = $this->createStub(OrderRepositoryInterface::class);
        $orders->method('findBySubmission')->willReturn($order);
        $sent = [];
        $client = $this->createStub(MollieApiClient::class);
        $client->method('send')->willReturnCallback(function (CreatePaymentRequest $request) use (&$sent): never {
            $sent[] = $request->payload()->all();
            throw $this->createStub(ApiException::class);
        });
        $urls = $this->createStub(UrlGeneratorInterface::class);
        $urls->method('generate')->willReturn('https://shop.example/_hive/webhook/mollie');
        $returnUrls = $this->createStub(ReturnUrlServiceInterface::class);
        $returnUrls->method('buildSignedFinalUrl')->willReturn('https://shop.example/thanks');
        $requests = new MolliePaymentRequests(new PaymentDescription(new IdentityTranslator()), new MollieOrderDetails($orders, new InMemoryShopSettings()));

        self::assertNull(new MollieProvider($client, new MolliePaymentUrls($urls, $returnUrls), $requests)->startPayment(new SubmissionPayment($submission, 1500, 'EUR', 'mollie')));

        self::assertCount(2, $sent);
        [$full, $plain] = $sent;
        self::assertSame([['Shirt', 2, '10.00', '20.00', '3.47'], ['Discount', 1, '-5.00', '-5.00', '-0.87']], array_map(static fn (MollieLine $line): array => [$line->description, $line->quantity, $line->unitPrice->value, $line->totalAmount->value, $line->vatAmount?->value], $full['lines']->items));
        self::assertSame(['Jan', 'de Vries', 'Damrak 1', 'NL', 'jan@example.test'], [$full['billingAddress']->givenName, $full['billingAddress']->familyName, $full['billingAddress']->streetAndNumber, $full['billingAddress']->country, $full['billingAddress']->email]);
        self::assertNull($plain['lines']);
        self::assertNull($plain['billingAddress']);
    }

    public function testARefundSendsTheAmountAndTheIdempotencyKey(): void
    {
        $client = $this->createMock(MollieApiClient::class);
        $refund = new Refund($client);
        $refund->id = 're_123';
        $refund->status = 'pending';
        $client->expects(self::once())->method('setIdempotencyKey')->with('dialog-key')->willReturnSelf();
        $client->expects(self::once())->method('send')->with(self::equalTo(new CreatePaymentRefundRequest('tr_paid', '', new Money(currency: 'EUR', value: '9.00'))))->willReturn($refund);

        $answer = $this->provider($client)->refund($this->paidPayment(), new Amount(900, 'EUR'), 'dialog-key');

        self::assertSame('re_123', $answer->reference);
        self::assertSame(RefundStatus::Pending, $answer->status);
    }

    #[DataProvider('refundStatuses')]
    public function testRefundStatusMapping(string $status, RefundStatus $expected): void
    {
        $client = $this->createStub(MollieApiClient::class);
        $refund = new Refund($client);
        $refund->status = $status;
        $client->method('send')->willReturn($refund);

        self::assertSame($expected, $this->provider($client)->fetchRefundStatus($this->paidPayment(), 're_123'));
    }

    /**
     * @return iterable<string, array{string, RefundStatus}>
     */
    public static function refundStatuses(): iterable
    {
        yield 'queued' => ['queued', RefundStatus::Pending];
        yield 'pending' => ['pending', RefundStatus::Pending];
        yield 'processing' => ['processing', RefundStatus::Pending];
        yield 'refunded' => ['refunded', RefundStatus::Refunded];
        yield 'failed' => ['failed', RefundStatus::Failed];
        yield 'canceled' => ['canceled', RefundStatus::Failed];
    }

    public function testARefusedRefundIsReportedAsAFailure(): void
    {
        $client = $this->createStub(MollieApiClient::class);
        $client->method('setIdempotencyKey')->willReturnSelf();
        $failure = $this->createStub(ApiException::class);
        $client->method('send')->willThrowException($failure);

        try {
            $this->provider($client)->refund($this->paidPayment(), new Amount(900, 'EUR'), 'dialog-key');
            self::fail('Expected an exception for a refused refund.');
        } catch (\RuntimeException $exception) {
            self::assertSame($failure, $exception->getPrevious());
        }
    }

    private function paidPayment(): SubmissionPayment
    {
        return new SubmissionPayment(new Submission(new \Yiggle\Hive\Form\Domain\Model\Form(), 'paid'), 2800, 'EUR', 'mollie')->recordCheckout('tr_paid');
    }

    private function fetch(string $status, bool $paid, ?string $refunded, ?Money $chargedBack = null): ProviderPayment
    {
        $client = $this->createStub(MollieApiClient::class);
        $payment = new Payment($client);
        $payment->status = $status;
        $payment->paidAt = $paid ? '2026-10-30T10:00:00+00:00' : null;
        $payment->amount = new Money(currency: 'EUR', value: '10.00');
        $payment->amountRefunded = $refunded !== null ? new Money(currency: 'EUR', value: $refunded) : null;
        $payment->amountChargedBack = $chargedBack;
        $client->method('send')->willReturn($payment);

        return $this->provider($client)->fetchPayment('tr_123');
    }

    private function provider(MollieApiClient $client): MollieProvider
    {
        return new MollieProvider(
            $client,
            new MolliePaymentUrls($this->createStub(UrlGeneratorInterface::class), $this->createStub(ReturnUrlServiceInterface::class)),
            new MolliePaymentRequests(new PaymentDescription(new IdentityTranslator())),
        );
    }
}

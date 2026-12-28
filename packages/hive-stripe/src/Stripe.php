<?php

declare(strict_types=1);

namespace Yiggle\HiveStripe;

use Psr\Log\LoggerInterface;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Payment\Application\AsPaymentProvider;
use Yiggle\Hive\Payment\Application\PaymentProviderInterface;
use Yiggle\Hive\Payment\Application\ProviderCheckout;
use Yiggle\Hive\Payment\Application\ProviderPayment;
use Yiggle\Hive\Payment\Application\ProviderRefund;
use Yiggle\Hive\Payment\Application\RefundingPaymentProviderInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPaymentInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Submission\Application\Security\ReturnUrlServiceInterface;
use Yiggle\HiveStripe\Client\StripeClient;
use Yiggle\HiveStripe\Client\StripeRefusal;

/**
 * Payments on the page of Stripe, with the methods the account has turned on.
 *
 * @internal
 */
#[AsPaymentProvider(self::ALIAS)]
final readonly class Stripe implements PaymentProviderInterface, RefundingPaymentProviderInterface
{
    public const string ALIAS = 'stripe';

    public const string NAME = 'Stripe';

    public function __construct(
        private StripeClient $stripe,
        private CheckoutRequest $checkout,
        private Cancelling $cancelling,
        private ReturnUrlServiceInterface $returnUrls,
        private Chargebacks $chargebacks,
        private LoggerInterface $logger,
    ) {
    }

    #[\Override]
    public function isEnabled(): bool
    {
        return $this->stripe->isConfigured();
    }

    #[\Override]
    public function startPayment(SubmissionPaymentInterface $payment): ?ProviderCheckout
    {
        $submission = $payment->getSubmission();
        $page = $submission->getReturnUrl();
        if (! $this->isEnabled() || $payment->getAmountMinor() <= 0 || $page === null || $page === '') {
            return null;
        }
        $returnUrl = $this->returnUrls->buildSignedFinalUrl($page, $submission->getUuid(), $submission->getForm()->getUuid());
        $ticket = bin2hex(random_bytes(16));
        try {
            $session = $this->stripe->post('checkout/sessions', $this->checkout->for($payment, $returnUrl, $this->cancelling->url($ticket, $returnUrl)), $payment->getId());
        } catch (StripeRefusal $refusal) {
            $this->logger->error('Stripe refused to start a payment.', [
                'submission' => $submission->getUuid(),
                'exception' => $refusal,
            ]);

            return null;
        }
        [$id, $url] = [$session['id'] ?? null, $session['url'] ?? null];
        if (! \is_string($id) || ! \is_string($url)) {
            throw new \RuntimeException('Stripe returned a payment without a page to pay on.');
        }
        $this->cancelling->remember($ticket, $id);

        return new ProviderCheckout($id, $url);
    }

    #[\Override]
    public function fetchPayment(string $transactionId): ProviderPayment
    {
        $session = $this->stripe->get('checkout/sessions/' . rawurlencode($transactionId), [
            'expand' => ['payment_intent.latest_charge'],
        ]);
        $status = SessionStatus::of($session);
        $charge = \is_array($session['payment_intent'] ?? null) ? $session['payment_intent']['latest_charge'] ?? null : null;
        if ($status !== PaymentStatus::Completed || ! \is_array($charge)) {
            return new ProviderPayment($status);
        }
        $currency = strtoupper((string) ($charge['currency'] ?? ''));

        return new ProviderPayment(
            ($charge['refunded'] ?? false) === true ? PaymentStatus::Refunded : $status,
            StripeAmount::toMinor((int) ($charge['amount_refunded'] ?? 0), $currency),
            ($charge['disputed'] ?? false) === true ? $this->chargebacks->of((string) $charge['id'], $currency) : 0,
            new Money(StripeAmount::toMinor((int) ($charge['amount'] ?? 0), $currency), $currency),
        );
    }

    #[\Override]
    public function refund(SubmissionPaymentInterface $payment, Money $amount, string $idempotencyKey): ProviderRefund
    {
        $session = $this->stripe->get('checkout/sessions/' . rawurlencode($payment->getProviderReference() ?? throw new \RuntimeException('The payment has no Stripe id.')));
        $refund = $this->stripe->post('refunds', [
            'payment_intent' => $session['payment_intent'] ?? null,
            'amount' => StripeAmount::of($amount->minor, $amount->currency),
        ], $idempotencyKey);

        return new ProviderRefund((string) ($refund['id'] ?? throw new \RuntimeException('Stripe returned a refund without an id.')), self::refundStatus($refund));
    }

    #[\Override]
    public function fetchRefundStatus(SubmissionPaymentInterface $payment, string $refundReference): RefundStatus
    {
        return self::refundStatus($this->stripe->get('refunds/' . rawurlencode($refundReference)));
    }

    /**
     * @param array<string, mixed> $refund
     */
    private static function refundStatus(array $refund): RefundStatus
    {
        return match ($refund['status'] ?? null) {
            'succeeded' => RefundStatus::Refunded,
            'failed', 'canceled' => RefundStatus::Failed,
            default => RefundStatus::Pending,
        };
    }
}

# Payment providers

> **Who is this for:** developers connecting a payment service provider other than Mollie, which is built in, and Stripe, which is
> [a package](https://github.com/Predjee/hive-bundle/blob/main/packages/hive-stripe/README.md).
> **What you will know:** how to write and register a provider, which URLs it must use, and what the bundle guarantees around it.

Payment providers exist only when Commerce is enabled (`commerce.enabled: true`). Editors pick an enabled provider
per form on the payment tab.

| `@api` type | Role |
|-------------|------|
| `Payment\Application\AsPaymentProvider` | Attribute that registers the provider under its alias (tag `AsPaymentProvider::TAG`). |
| `Payment\Application\PaymentProviderInterface` | The contract: start an attempt, fetch its status. |
| `Payment\Domain\Model\SubmissionPaymentInterface` | The attempt: amount, currency, submission, provider reference. |
| `Payment\Domain\Model\PaymentStatus` | The status you map the provider's status to. |
| `Payment\Application\PaymentNewsInterface` | Tell that a payment changed, from a webhook of your own. |
| `Payment\Application\PaymentDescription` | What the customer reads at the provider: the form and the reference. |
| `Submission\Application\Security\ReturnUrlServiceInterface` | Signs the URL the visitor returns to. |

```mermaid
sequenceDiagram
    actor Customer
    participant Hive
    participant You as Your provider class
    participant PSP as The payment service
    Hive->>You: start the attempt
    You->>PSP: amount, description, return URL, webhook URL
    PSP-->>You: id and payment page
    You-->>Hive: ProviderCheckout
    Hive-->>Customer: to the payment page
    Customer->>PSP: pays
    PSP->>Hive: POST /_hive/webhook/{alias}
    Hive->>You: fetchPayment(id)
    You->>PSP: how is it going?
    You-->>Hive: ProviderPayment with a PaymentStatus
    Customer->>Hive: comes back, asked in the same way
```

You write the three arrows that touch the payment service; the rest is there.

## 1. Generate the provider

```bash
bin/console make:hive-payment-provider
```

## 2. Write the provider

```php
// src/HiveForm/AcmePayProvider.php
<?php

declare(strict_types=1);

namespace App\HiveForm;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Yiggle\Hive\Payment\Application\AsPaymentProvider;
use Yiggle\Hive\Payment\Application\PaymentProviderInterface;
use Yiggle\Hive\Payment\Application\ProviderCheckout;
use Yiggle\Hive\Payment\Application\ProviderPayment;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPaymentInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Submission\Application\Security\ReturnUrlServiceInterface;

#[AsPaymentProvider(self::ALIAS)]
final readonly class AcmePayProvider implements PaymentProviderInterface
{
    public const string ALIAS = 'acme';

    public function __construct(
        private HttpClientInterface $acmeClient,
        private UrlGeneratorInterface $urls,
        private ReturnUrlServiceInterface $returnUrls,
    ) {
    }

    public function isEnabled(): bool
    {
        return true;
    }

    public function startPayment(SubmissionPaymentInterface $payment): ?ProviderCheckout
    {
        $submission = $payment->getSubmission();
        $returnUrl = $submission->getReturnUrl();
        if ($returnUrl === null) {
            return null;
        }

        $response = $this->acmeClient->request('POST', '/payments', ['headers' => ['Idempotency-Key' => $payment->getId()], 'json' => [
            'amount' => $payment->getAmountMinor(),
            'currency' => $payment->getCurrency(),
            'description' => $submission->getForm()->getTitle(),
            'redirect_url' => $this->returnUrls->buildSignedFinalUrl($returnUrl, $submission->getUuid(), $submission->getForm()->getUuid()),
            'webhook_url' => $this->urls->generate('hive_payment_webhook', ['provider' => self::ALIAS], UrlGeneratorInterface::ABSOLUTE_URL),
        ]])->toArray();

        return new ProviderCheckout((string) $response['id'], (string) $response['checkout_url']);
    }

    public function fetchPayment(string $transactionId): ProviderPayment
    {
        $payment = $this->acmeClient->request('GET', '/payments/' . rawurlencode($transactionId))->toArray();

        $status = match ($payment['status'] ?? null) {
            'paid' => PaymentStatus::Completed,
            'pending' => PaymentStatus::Pending,
            'canceled' => PaymentStatus::Cancelled,
            'expired' => PaymentStatus::Expired,
            'refunded' => PaymentStatus::Refunded,
            'failed' => PaymentStatus::Failed,
            default => PaymentStatus::Open,
        };

        return new ProviderPayment(
            $status,
            (int) ($payment['amount_refunded'] ?? 0),
            (int) ($payment['amount_charged_back'] ?? 0),
            new Money((int) $payment['amount'], (string) $payment['currency']),
        );
    }
}
```

Configure the scoped client (`framework.http_client.scoped_clients.acme.client`) with the provider's base URL and API
key; `isEnabled()` may return `false` when the key is missing, which hides the provider in the admin.

## The contract

- **Alias.** It is part of the webhook URL and stored with every payment. Never change it once payments use it.
  Two providers with the same alias fail the container build.
- **`startPayment()`** creates the attempt at the provider and returns a `ProviderCheckout` with the provider's id
  and the checkout URL. The bundle stores the id, by which the webhook and the return page find the attempt, and
  sends the customer to the URL. Return null when the payment cannot be paid with your provider, or throw when the
  provider refuses; either way the bundle marks the attempt `failed`, dispatches `PaymentFailedEvent` and shows the failure page
  with a retry. Pass `$payment->getId()` on as the idempotency key when your provider has one: Hive asks again with the same payment when
  a request stopped halfway, and should get the same checkout.
- **`fetchPayment()`** returns a `ProviderPayment`: the provider's current status and, in minor units, how much of
  the payment was refunded and charged back in total. A partially refunded payment stays `Completed`; report
  `Refunded` only when all of it went back. A chargeback is an amount, never a status: the bundle marks the payment
  and the order *charged back* itself. Report 0 for what your provider does not tell. The last argument is what the customer paid, in the currency they
  paid in: Hive completes nothing when that is less than was asked. Leave it out only when your provider does not say. Throw on API errors instead of
  guessing: the webhook then answers 500 and the provider retries, rather than a paid submission being marked
  failed.
- **Webhook.** The provider posts to `hive_payment_webhook` (`/_hive/webhook/{provider}`) with the transaction
  id as `id` in the form body, the query or a JSON body. The bundle never trusts the request: it calls
  `fetchPayment()` and applies the result: a refund made in your dashboard is recorded, with a credit note when
  the form sends invoices.
  A provider whose call looks different gets a route of your own under `/_hive/`: check its signature, find the
  transaction id and pass it to `PaymentNewsInterface::about()`, which does the same. The Stripe package is an example.
- **Return.** Send the visitor back to the signed URL from `buildSignedFinalUrl()`. The return page also calls
  `fetchPayment()`; URL parameters never mark a payment paid.

## Refunds

Implement `RefundingPaymentProviderInterface` as well to let editors refund from the admin. Without it the admin
offers no refund for your provider's payments and points the editor to your dashboard instead.

```php
public function refund(SubmissionPaymentInterface $payment, Money $amount, string $idempotencyKey): ProviderRefund
{
    $response = $this->acme->request('POST', '/payments/' . $payment->getProviderReference() . '/refunds', [
        'headers' => ['Idempotency-Key' => $idempotencyKey],
        'json' => ['amount' => $amount->minor, 'currency' => $amount->currency],
    ])->toArray();

    return new ProviderRefund($response['id'], match ($response['status']) {
        'succeeded' => RefundStatus::Refunded,
        'failed', 'cancelled' => RefundStatus::Failed,
        default => RefundStatus::Pending,
    });
}

public function fetchRefundStatus(SubmissionPaymentInterface $payment, string $refundReference): RefundStatus
{
    // Same mapping, for the refund the provider calls back about.
}
```

- **The amount** is worked out by the bundle from the stored order lines, never by the provider or the browser.
- **The idempotency key** is the same when the bundle retries a refund it could not deliver. Pass it on, so a retry
  never sends money twice. Throw when the provider cannot be reached: the refund stays pending and is sent again.
- **Status.** Return `Pending` while the money is on its way. The bundle asks `fetchRefundStatus()` again when your
  webhook calls `/_hive/webhook/{provider}` for the payment; only `Refunded` issues the credit note and the mail.

## What the bundle guarantees

- A retry is a new attempt and never overwrites an earlier one. Who clicks twice, or comes back within five minutes to pay the same, goes on with
  the same checkout.
- Status changes follow `PaymentStatus::canTransitionTo()`: a completed attempt only moves to refunded, a refunded
  one never moves. Repeated webhooks and returns complete a submission once and send its mails once.
- An unknown reference, also one of another provider, answers 200 before any API call and is logged.
- What was interrupted after the payment came in is finished by the next webhook or by the worker, once. The worker also asks your provider about
  payments and refunds that stay open, so a webhook that never came is no loss.

The lifecycle around the attempt is in [Architecture](../architecture.md#payment-lifecycle). Try the flow locally
with the fake provider, see [Configuration](../../user/configuration.md#testing-payments-locally).

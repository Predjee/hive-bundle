# E-invoice channels and Peppol access points

> **Who is this for:** developers who send e-invoices over another network or through another Peppol access point.
> **What you will know:** how a channel and an access point are written and registered, and what the bundle does around
> them.

The bundle sends each invoice and credit note to a business customer as an e-invoice: Peppol BIS Billing 3.0 UBL,
through the Peppol access point configured under `yiggle_hive.commerce.invoices.peppol`. It ships one access point,
Recommand. Add an access point to send through another provider; add a channel to send over another network
([ADR 050](../../adr/050-e-invoices-go-out-through-channels.md)).

| `@api` type | Role |
|-------------|------|
| `Invoicing\Domain\EInvoice\EInvoiceDocument` | The issued invoice in EN 16931 terms, with the PDF as `copy`; every format is written from it. |
| `Invoicing\Application\EInvoice\Channel\EInvoiceChannelInterface` | A network: does it reach the buyer, send, what is the status. |
| `Invoicing\Application\EInvoice\Channel\AsEInvoiceChannel` | Registers a channel under an alias and a priority. |
| `Invoicing\Application\EInvoice\Peppol\PeppolAccessPointInterface` | A Peppol access point's API: look up, send, status, webhook, setup. |
| `Invoicing\Application\EInvoice\Peppol\AsPeppolAccessPoint` | Registers an access point under an alias. |
| `Invoicing\Domain\EInvoice\EInvoiceDeliveryFailed` | Thrown `temporarily()` (tried again) or `permanently()` (the delivery fails). |
| `Invoicing\Domain\EInvoice\EInvoiceDeliveryStatus` | `queued`, `sent`, `delivered`, `not_reached`, `failed`. |

## How an e-invoice goes out

```mermaid
sequenceDiagram
    participant I as InvoiceIssuedEvent
    participant Q as SendEInvoice (async)
    participant C as EInvoiceChannelInterface
    participant A as PeppolAccessPointInterface
    I->>C: reach(document), by priority, while issuing
    C->>A: receives(participant, type)
    A-->>C: true
    I->>Q: route found
    Q->>C: send(document, route, key)
    C->>A: send(ubl, recipient, key)
    A-->>Q: EInvoiceReceipt
    A--)Q: webhook, or status() every 15 minutes
```

- Only a business customer's invoice is sent. A document that lacks what an e-invoice needs, or a buyer no channel
  reaches, is *not reached*: the customer's mail carries the PDF and the UBL.
- `reach()` runs while the invoice is issued, before the mail that links it goes out, so the mail leaves the UBL out
  for a buyer a channel reaches. Answer within a few seconds. A lookup that fails leaves the UBL out and is tried
  again from the queue; a delivery that then ends *not reached* or *failed* sends the customer a mail with the UBL.
- One delivery per invoice. The idempotency key is the same on every attempt, so a retry never sends twice.
- `EInvoiceDeliveryFailed::temporarily()` is tried again by Messenger, five attempts in all; `permanently()` fails the
  delivery at once. Its message is shown to technical roles only.

## Add a Peppol access point

```php
// src/Peppol/AcmeAccessPoint.php
<?php

declare(strict_types=1);

namespace App\Peppol;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Yiggle\Hive\Invoicing\Application\EInvoice\Peppol\AsPeppolAccessPoint;
use Yiggle\Hive\Invoicing\Application\EInvoice\Peppol\PeppolAccessPointInterface;
use Yiggle\Hive\Invoicing\Application\EInvoice\Peppol\PeppolDocumentType;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryFailed;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryStatus;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceIdentifier;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceReceipt;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceStatusUpdate;

#[AsPeppolAccessPoint(alias: 'acme')]
final readonly class AcmeAccessPoint implements PeppolAccessPointInterface
{
    public function __construct(
        private HttpClientInterface $acmeClient,
    ) {
    }

    public function receives(EInvoiceIdentifier $participant, PeppolDocumentType $type): bool
    {
        $response = $this->acmeClient->request('GET', '/participants/' . rawurlencode($participant->toString()));
        if ($response->getStatusCode() >= 500) {
            throw EInvoiceDeliveryFailed::temporarily('Acme lookup unavailable.');
        }

        return \in_array($type->identifier(), $response->toArray(false)['documentTypes'] ?? [], true);
    }

    public function send(string $ubl, EInvoiceIdentifier $recipient, string $idempotencyKey): EInvoiceReceipt
    {
        $response = $this->acmeClient->request('POST', '/documents', [
            'headers' => ['Idempotency-Key' => $idempotencyKey, 'Content-Type' => 'application/xml'],
            'body' => $ubl,
        ]);
        if ($response->getStatusCode() >= 400) {
            throw EInvoiceDeliveryFailed::permanently($response->getContent(false));
        }

        return new EInvoiceReceipt($response->toArray()['id']);
    }

    public function status(string $messageId): EInvoiceDeliveryStatus
    {
        return match ($this->acmeClient->request('GET', '/documents/' . $messageId)->toArray()['state'] ?? null) {
            'delivered' => EInvoiceDeliveryStatus::Delivered,
            'rejected' => EInvoiceDeliveryStatus::Failed,
            default => EInvoiceDeliveryStatus::Sent,
        };
    }

    public function webhook(string $body, array $headers): ?EInvoiceStatusUpdate
    {
        return null;
    }

    public function setupProblems(): array
    {
        return [];
    }
}
```

```yaml
# config/packages/yiggle_hive.yaml
yiggle_hive:
    commerce:
        invoices:
            peppol:
                enabled: true
                access_point: acme
```

- `receives()` asks for one document type: a receiver registers for invoices and credit notes separately.
- `send()` gets the UBL as written; send it unchanged. Pass the idempotency key on, so a retry sends once.
- `webhook()` returns null for a request you cannot verify. The bundle's endpoint is `POST /_hive/e-invoice/webhook`;
  register it with your provider. Without a webhook, `status()` is asked every 15 minutes for unsettled deliveries.
- `setupProblems()` lists what keeps the access point from sending; `bin/console yiggle:hive:check` shows it.

## Add a channel

A channel sends over another network, such as a national one. It gets the whole `EInvoiceDocument` and writes the
format that network wants.

```php
// src/EInvoice/NationalNetworkChannel.php
<?php

declare(strict_types=1);

namespace App\EInvoice;

use Yiggle\Hive\Invoicing\Application\EInvoice\Channel\AsEInvoiceChannel;
use Yiggle\Hive\Invoicing\Application\EInvoice\Channel\EInvoiceChannelInterface;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryStatus;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDocument;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceIdentifier;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceReceipt;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceRoute;

#[AsEInvoiceChannel(alias: 'national', priority: 10)]
final readonly class NationalNetworkChannel implements EInvoiceChannelInterface
{
    public function reach(EInvoiceDocument $document): ?EInvoiceRoute
    {
        $vatNumber = $document->buyer->vatNumber();
        if ($document->buyer->address->countryCode !== 'IT' || $vatNumber === null) {
            return null;
        }

        return new EInvoiceRoute('national', EInvoiceIdentifier::of('0211', $vatNumber));
    }

    public function send(EInvoiceDocument $document, EInvoiceRoute $route, string $idempotencyKey): EInvoiceReceipt
    {
        // Write the network's format from $document and hand it over.
        return new EInvoiceReceipt('national-' . $document->header->number);
    }

    public function status(string $messageId): EInvoiceDeliveryStatus
    {
        return EInvoiceDeliveryStatus::Sent;
    }
}
```

The channel with the highest priority is asked first; the bundle's Peppol channel has priority 0. The alias is stored
with each delivery, so do not change it once deliveries use it.

## Validation

The bundle checks its UBL against the UBL 2.1 schema in its tests and against the official Peppol rules in CI. An
access point validates again before it sends; its refusal fails the delivery with the rule in the error.

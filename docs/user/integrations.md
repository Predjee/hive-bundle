# Integrations

> **Who is this for:** editors who connect a form to another system, and the developer of that system.
> **What you will know:** how to set up a connection, check that it works, change its secret, and what the receiving
> system gets.

The *Connections* section, the last one on a form's *Settings* tab, sends every submission to another system, for example a CRM or a spreadsheet tool.
Each connection (a *webhook*) is a card.

```mermaid
sequenceDiagram
    actor Visitor
    participant Hive as Your site
    participant Other as The other system
    Visitor->>Hive: sends the form
    Hive-->>Visitor: Thank you, at once
    Hive->>Other: the answers, signed with the secret
    alt accepted
        Other-->>Hive: 2xx
        Hive->>Hive: Delivered
    else an error or no answer in 10 seconds
        Other-->>Hive: 5xx or nothing
        Hive->>Other: tries again a few times, with the same delivery id
        Hive->>Hive: then Failed messages, where you can retry
    end
```

## Setting up a connection

1. Open the form, go to *Settings* and scroll to *Connections*.
2. Click *Add a connection* and complete the sentence: "Send the answers to [address] when [moment]".
   - The address is the `https` address the developer of the receiving system gives you. Only public `https`
     addresses are accepted.
   - The moment is *a form is completed (after payment, if needed)*, *a form is sent*, or both. Without payments a
     form is completed as soon as it is sent.
   - Switch on *Also when a submission is cancelled* to get a message when an editor cancels a submission in
     the inbox.
   - With payments, switch on *Also when money is refunded* to get a message for every refund as well.
3. Save. The connection now gets its secret; open *Advanced* to copy it for the developer.

## Checking that it works

- The card shows the last delivery: when, and whether it was delivered. *Show earlier deliveries* lists the last 20
  attempts. A failed delivery is retried automatically.
- *Send test message* posts an example submission, signed with the real secret, and shows straight away whether the
  receiving system accepted it. Save your changes first: the test uses the saved address. Test messages carry the
  header `X-Hive-Test: 1` and do not count as deliveries.

| The card says | Meaning | What to do |
|---------------|---------|------------|
| *Delivered* | The receiving system accepted the message. | Nothing. |
| *The receiving system answered with an error (…)* | It answered, but not with a `2xx` status. | Ask its developer; the number is the status it sent. |
| *The receiving system could not be reached* | No answer within 10 seconds, or the address does not exist. | Check the address. |
| *Not sent: use an https address on the internet* | The address is not `https`, or points to a private network. | Use the public `https` address. |

## The secret

Every message is signed with the connection's secret, so the receiving system can check it really comes from this
site. Under *Advanced* the secret is hidden except for its last four characters; *Copy* puts it on the clipboard.

Only roles with view on `yiggle.hive.integrations` see *Connections* and the secret; changing webhooks,
sending a test message or creating a new secret needs edit. See [Operating](operating.md#before-you-go-live).

*New secret* replaces it after a confirmation. The old secret stops working at once, so give the new one to the
receiving system right away. Do this when the secret may have leaked.

## What the receiver gets

| Event | Sent when |
|-------|-----------|
| `submission.created` | The submission is stored, before any payment. |
| `submission.completed` | The payment succeeded, or the form completed without payment. |
| `submission.cancelled` | An editor cancelled the submission in the inbox. It refunds nothing; a refund sends `submission.refunded`. |
| `submission.refunded` | Money went back to the customer: once per refund, also for a partial one. |
| `submission.payment_received` | An editor recorded money received for an order paid by transfer or in cash: once per amount, also for a part. A settled difference or money paid back sends nothing. |
| `submission.invoice_overdue` | An invoice that asks for payment is still not paid in full the day after its due date: once per invoice, in the morning. |
| `submission.fulfilment_changed` | With the shop: an editor marked an order as sent, ready or picked up, or put that back. Once per change; `delivery.state` says which and `delivery.trackingUrl` holds the link to follow the parcel. |
| `submission.withdrawn` | With the shop: a customer withdrew from the order through the withdrawal form. Once per withdrawal; the payload is the order's. It cancels and refunds nothing. |
| `submission.returned` | With the shop: goods of an order come back. Once when it is announced, and again when they arrive, when it is settled or called off; the payload is the order's. |

A `POST` with `Content-Type: application/json` and these headers:

| Header | Content |
|--------|---------|
| `X-Hive-Event` | The event, for example `submission.completed`. |
| `X-Hive-Delivery` | One id per submission and event; a retry sends the same id. |
| `X-Hive-Test` | `1` on a test message from the admin; absent on real deliveries. |
| `X-Hive-Signature` | `t=<unix time>,v1=<hex HMAC-SHA256 of "<t>.<raw body>" with the secret>` |

```json
{
    "version": 2,
    "id": "4f1c…",
    "event": "submission.completed",
    "occurredAt": "2026-11-23T20:15:00+01:00",
    "form": { "id": "0193…", "title": "Avondvierdaagse 2027" },
    "submission": {
        "id": "0193…",
        "reference": "K7M4-Q2XP",
        "createdAt": "2026-11-23T20:14:31+01:00",
        "status": "completed",
        "currency": "EUR",
        "totalMinor": 1500
    },
    "answers": [
        { "step": "0193…", "name": "first_name", "label": "First name", "type": "text", "value": "Jan", "display": "Jan" },
        { "step": "0193…", "name": "distance", "label": "Distance", "type": "choice_with_price", "value": "10", "display": "10 km" }
    ],
    "receipt": {
        "currency": "EUR",
        "lines": [
            { "label": "Distance", "description": "10 km", "group": null, "item": null, "quantity": 1, "itemReference": null, "amountMinor": 1500 }
        ],
        "subtotalMinor": 1376,
        "vat": [ { "rate": "9", "jurisdiction": "NL", "scheme": "origin", "netMinor": 1376, "vatMinor": 124 } ],
        "totalMinor": 1500
    }
}
```

- `answers` lists every input field in form order, also when empty or hidden (`null`). `value` is the stored value
  (option values, `true`/`false`, `Y-m-d` dates, lists for repeatable groups); `display` is the readable value of the
  mails.
- `submission.id` is the submission's UUID; `submission.reference` is the short code the person sees in mails, the
  inbox and on the bank statement (eight letters and digits in two groups, unique per installation).
- `submission.status` is one of `submitted`, `awaiting_payment`, `completed`, `cancelled`.
- Amounts are integers in the minor unit of their currency (cents for the euro, yen for the yen). `submission.currency`, `submission.totalMinor` and `receipt` are left out when the site
  has payments switched off; `vat` is empty without VAT rates. Each `vat` row adds up the lines taxed alike, as on the
  invoice: `rate` as a percentage (`"21"`, `"5.5"`) or `"exempt"`, the
  `jurisdiction` whose rate applied (`NL`, or `US-CA` with a subdivision) and the `scheme` (`origin`, `destination`,
  `reverse_charge`, `zero_rated`, `exempt`).
- With payments switched on, `submission` also carries `paymentStatus` (the latest payment, `null` before one was
  started), `invoiceNumber` and `creditNoteNumber` (the latest of each, `null` while none was issued), and for an
  invoice that asks for payment its `dueDate` (`Y-m-d`) and `amountOpenMinor` (what is still to pay; below zero when
  paid too much), both `null` otherwise.
  `submission.paymentStatus` is one of `open`, `pending`, `completed`, `cancelled`, `failed`, `expired`, `refunded`,
  `charged_back`.
- With the shop switched on, a line of a product has its `quantity`, the article number in `description` and its
  `itemReference`, and `delivery` says where the goods go: `way` (`send`, `pick_up`), `method`, `state` (`open`, `sent`,
  `ready`, `picked_up`), `trackingUrl`, `name`, `street`, `postalCode`, `city` and `country`. It is `null` when nothing
  is delivered. No message goes out when an order is marked as sent.
- New keys may be added within version 1; existing keys keep their meaning.

### Checking the signature

The receiver answers any `2xx` status within 10 seconds; redirects are not followed. Anything else is retried with the
same delivery id, so the receiver must ignore ids it already processed. It must also check the signature in constant
time and reject timestamps older than five minutes:

```php
[$t, $v1] = sscanf($request->headers->get('X-Hive-Signature'), 't=%d,v1=%s');
$expected = hash_hmac('sha256', $t . '.' . $request->getContent(), $secret);

if (! hash_equals($expected, (string) $v1) || abs(time() - $t) > 300) {
    throw new AccessDeniedHttpException();
}
```

Only public `https` addresses are accepted. When the secret leaks, create a new one under *Advanced* and give it to the
receiver at once.

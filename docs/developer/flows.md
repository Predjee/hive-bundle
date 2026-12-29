# What happens when

> **Who is this for:** developers who want to follow one action through the code, to extend it or to find out why something did not happen.
> **What you will know:** which classes, events and messages take part in the main flows, in order.

[Architecture](architecture.md) has the map; this page has the routes on it. Names are class names, so you can search for them. Build only on the ones marked `@api`; they
are listed in [Reference](reference.md).

Two rules hold everywhere:

- **The request stores, the worker tells.** What the visitor waits for is written in one transaction. Mails, webhooks and other systems go on the queue.
- **Slices listen, they do not call.** `Ordering` does not know the shop, the invoices or the warehouse. It says what happened, with an event.

| Flow | Starts with |
|------|-------------|
| [Something in the cart](#something-in-the-cart) | *Add to cart* |
| [Placing an order](#placing-an-order) | *Order and pay* |
| [The payment comes in](#the-payment-comes-in) | The provider's webhook, or the customer coming back |
| [Who listens to an order](#who-listens-to-an-order) | `OrderPlacedEvent`, `OrderPaidEvent`, `OrderRefundedEvent` |
| [Sending a parcel](#sending-a-parcel) | *Mark as sent…* |
| [A picking round](#a-picking-round) | *Start picking* |
| [Refunding](#refunding) | *Refund money…* |
| [Telling another system](#telling-another-system) | An order that is placed or changes |
| [Logging in](#logging-in) | An email address |
| [Saving a product](#saving-a-product) | *Save and publish* |
| [Every day](#every-day) | The scheduler |

## Something in the cart

```mermaid
sequenceDiagram
    actor Visitor
    participant Cart as CartEditor
    participant Reader as CartReader
    participant Prices
    participant Promotions
    Visitor->>Cart: item, units, own texts
    Cart->>Cart: hive_shop_carts, by the hash of the cookie
    Visitor->>Reader: opens the cart
    Reader->>Prices: what does it cost now?
    Prices-->>Reader: price, sale or agreement
    Reader->>Promotions: which units are for less?
    Reader-->>Visitor: CartView, with what changed since
```

Nothing is reserved yet, and the price in `hive_shop_cart_lines` is only there to say that it changed.

## Placing an order

The checkout is a form of the kind `CheckoutFormKind`. The steps run as in [Website request](architecture.md#website-request); this is the last button.

```mermaid
sequenceDiagram
    actor Visitor
    participant Finish as FlowFinisher
    participant Check as SubmittedDataProcessorInterface
    participant Maker as SubmissionCreator
    participant Store as SubmissionStore
    participant Gate as CompletionGateInterface
    Visitor->>Finish: Order and pay
    Finish->>Check: CartCheck, DeliveryCheck, yours
    alt refused
        Check-->>Visitor: SubmittedDataRejected, nothing is stored
    else fine
        Finish->>Maker: CompleteSubmission
        Maker->>Maker: receipt: CartLineSource + priced fields + discount
        Maker->>Gate: holds()
        Maker->>Store: submission, order and reservations, in one transaction
        Store-->>Maker: SubmissionCreatedEvent, then OrderPlacedEvent
        alt to be paid online
            Maker->>Gate: start()
            Gate-->>Visitor: to the payment page
        else nothing to pay now
            Maker-->>Visitor: Thank you, and ProcessSubmission on the queue
        end
    end
```

- The browser never sends a price. `CartLineSource` gives the lines, `PriceCalculator` prices them again.
- `ShopAvailability` reserves the units under the lock of the item, so two customers never get the last one.
- To refuse or change an order yourself, implement `SubmittedDataProcessorInterface`
  ([Refuse or change an order](extending/market-rules.md#refuse-or-change-an-order)).

## The payment comes in

The webhook and the customer coming back often arrive together. Both end in `PaymentStatusProcessor`, and the second waits for the first.

```mermaid
sequenceDiagram
    participant Provider
    participant Hook as PaymentWebhookController
    participant Status as PaymentStatusProcessor
    participant Change as PaymentStatusChange
    participant Tell as PaymentFollowUps
    participant Queue
    Provider->>Hook: POST /_hive/webhook/{provider}
    Hook->>Status: processByTransactionId()
    Status->>Provider: fetchPayment()
    Provider-->>Status: the status and what was paid
    Status->>Change: follow(), under the lock of the submission
    alt nothing new, or another request was first
        Change-->>Status: no
    else a new status
        Change->>Change: payment, submission, order, places and stock,<br/>and what has to be told, in one transaction
        Status->>Tell: finish()
        Tell->>Tell: OrderPaidEvent, SubmissionCompletedEvent
        Tell->>Queue: ProcessSubmission, SendWebhook
        Tell->>Tell: it is told, in the same transaction
    end
    Hook-->>Provider: 200, or 500 so it tries again
```

When a listener fails, the payment is known all the same and the telling is done again: by the next webhook, or by the worker, which looks every ten minutes. It also asks the provider
about payments and refunds that stay open.

What is in the call is never believed: only its transaction id is used, to ask the provider. A payment that comes in twice or after cancelling dispatches
`ExtraPaymentReceivedEvent`.

## Who listens to an order

```mermaid
flowchart LR
    Placed["OrderPlacedEvent"]
    Paid["OrderPaidEvent"]
    Refunded["OrderRefundedEvent"]
    Placed --> SF["StartFulfilment<br/>something to send"]
    Placed --> OC["OrderedCart<br/>empties the cart"]
    Placed --> IP["IssueInvoiceOnPlacement"]
    Paid --> OC
    Paid --> II["IssueInvoiceOnPayment"]
    Paid --> GC["SoldGiftCards<br/>IssueGiftCards"]
    Refunded --> II2["IssueInvoiceOnPayment<br/>credit note"]
    Refunded --> RN["RefundNotifier<br/>mail, webhook"]
    Refunded --> RG["RefundedGoods<br/>off the list to send"]
    Refunded --> GB["GiveBackPrepaid<br/>back on the gift card"]
    Placed --> ON["OrderNews<br/>TellOtherSystems"]
    Paid --> ON
    Refunded --> ON
```

Your listener stands beside these, with `#[AsEventListener]` ([Events](extending/events.md)). Every event is dispatched once per order, payment or refund.

| Event | Also listened to by |
|-------|---------------------|
| `SubmissionCreatedEvent` | `WebhookTrigger`; `OrderPlacedNotifier`, which turns it into `OrderPlacedEvent` |
| `SubmissionCompletedEvent` | `WebhookTrigger`, `DiscountUsageRecorder`, `LinkCompleted` (contacts), `WatchLowStock`, `RecordWithdrawal` |
| `OrderWithdrawnEvent` | `ShopWebhooks`; `WithdrawnOrders`, which starts a return when the goods went out |
| `SubmissionCancelledEvent` | `CancellationNotifier`, `WebhookTrigger`, `CancelUnpaidOrder`, `TicketsFollowSubmission` |
| `InvoiceIssuedEvent`, `CreditNoteIssuedEvent` | `SendEInvoiceOnIssue` |
| `StockChangedEvent` | `WatchRestock` (mails who waited), `RefreshSets` |

## Sending a parcel

```mermaid
sequenceDiagram
    actor Editor
    participant Label as LabelledParcels
    participant Service as ShippingServiceInterface
    participant Handling as OrderHandling
    participant Traffic as GoodsTraffic
    participant Queue
    Editor->>Label: Mark as sent…, Make the label
    Label->>Handling: assertMaySend()
    Label->>Service: label(shipment)
    alt the carrier refuses
        Service-->>Editor: ShippingFailed, with the reason. Nothing is sent
    else a label
        Label->>Handling: sendParcel(units, tracking link)
        Handling->>Traffic: moved()
        Traffic->>Traffic: GoodsMovedEvent, the warehouse takes them off their places
        Handling->>Handling: OrderFulfilmentChangedEvent or OrderParcelSentEvent
        Handling->>Queue: SendStatusMail to the customer
        Label-->>Editor: the label, to print
    end
```

- One order at a time, under a lock, as a label costs money. When storing fails after the label was made, the label is called off.
- Without a shipping service the editor's screen calls `OrderHandling` straight away. From your own code, call `OrderHandlingInterface` or `LabelledParcelsInterface`.
- What the carrier says later comes in through `ParcelNewsInterface` and becomes `ParcelStateChangedEvent`.

## Goods that come back

```mermaid
sequenceDiagram
    actor Customer
    actor Editor
    participant Returns
    participant Labels as ReturnLabels
    participant In as GoodsIn
    participant Money as MoneyBack
    participant Orders as MoneyOfOrdersInterface
    Customer->>Returns: announce(order, units)
    Returns->>Labels: tryFor(return), when the shop pays
    Returns-->>Customer: ReturnMails, with the address or the label
    Editor->>In: It arrived
    In->>In: releaseUnits() puts back what can be sold, GoodsMovedEvent its place
    In-->>Customer: mail
    Editor->>Orders: sendBack(units, the return as key)
    Orders-->>Money: OrderRefundedEvent
    Money->>Money: settle(return), and the withdrawal it came from
```

- Every step dispatches `ReturnChangedEvent` and queues the webhook `submission.returned`.
- `MoneyBack` listens to every refund, so one an editor makes from the payment settles the return as well.
- A carrier that does not answer never stops a customer: the label is made later, beside the order.

## A picking round

```mermaid
sequenceDiagram
    actor Picker
    participant Start as StartRound
    participant All as AllOrders
    participant Shop as OrdersToPickInterface
    participant Places as ShelfPlacesInterface
    Picker->>Start: these orders
    Start->>All: ofOrders()
    All->>Shop: our shop, WooCommerce, your ERP
    Shop-->>Start: goods per order
    Start->>Start: PickRound, a box per order, sets in their parts
    Start-->>Picker: the round
    loop per product, in walking order
        Picker->>Places: where does it lie?
        Picker->>Picker: scan, count, into the boxes
    end
    Picker->>Shop: this box is packed
    Shop->>Shop: sent, with label and mail
    Shop-->>Picker: done, and BoxSentEvent
```

`Picking` knows no shop. The shop offers its orders through the same interface as [any other system](extending/orders-to-pick.md), and the warehouse says where things lie
by decorating `ShelfPlacesInterface`.

## Refunding

```mermaid
sequenceDiagram
    actor Editor
    participant Refunds as OrderRefunds
    participant DB as hive_refunds
    participant Provider as RefundingPaymentProviderInterface
    participant Listeners
    Editor->>Refunds: these lines, with a key
    Refunds->>DB: reserve() locks the order and stores the refund
    alt the key was used before
        DB-->>Editor: the refund there is already
    else new
        Refunds->>Provider: refund, with the same key
        alt done
            Provider-->>Refunds: refunded
            Refunds->>Listeners: OrderRefundedEvent
        else no answer
            Refunds-->>Editor: On its way
            Note over Refunds,Provider: sync() asks again at the next webhook
        end
    end
```

The amount is worked out by `RefundCalculator` from the stored lines, never sent by the browser.

## Telling another system

```mermaid
stateDiagram-v2
    [*] --> Due: OrderNews queues TellOtherSystems
    Due --> Known: tell() answers with a reference
    Due --> Due: no answer, tried again later
    Due --> Refused: OrderRefused, the editor reads why
    Refused --> Due: Try again now
    Known --> Due: the order is paid, cancelled or refunded
```

The row in `hive_order_handovers` is stored with the order, so an order is never forgotten when the queue is lost. Write one class for your system:
[Orders, stock and prices of another system](extending/orders-elsewhere.md).

## Logging in

```mermaid
sequenceDiagram
    actor Customer
    participant Page as The account page
    participant Queue
    participant Handler as SendLoginLinkHandler
    participant Keys as AccountKeys
    Customer->>Page: email address
    Page->>Queue: SendLoginLink, for every address
    Page-->>Customer: the same answer for everybody
    Queue->>Handler: SendLoginLink
    Handler->>Handler: PeopleInterface::ofEmail()
    alt known
        Handler->>Keys: link(), stored as a hash
        Handler->>Customer: mail with the link
        Customer->>Page: opens it
        Page->>Keys: once, within 15 minutes
        Page-->>Customer: a cookie for account.days
    end
```

Since the search runs on the queue, the time the page takes tells nobody whether an address is known.

## Saving a product

```mermaid
sequenceDiagram
    actor Editor
    participant Bus as sulu_message_bus
    participant Catalogue
    participant Site as WebsitePublicationSubscriber
    participant Queue
    participant Index as SEAL
    Editor->>Bus: Save and publish
    Bus->>Catalogue: values, variants, article numbers
    Catalogue->>Catalogue: ProductChangedEvent
    Catalogue->>Site: address, cached pages, sitemap
    Catalogue->>Queue: ProductsChanged
    Bus-->>Editor: saved
    Queue->>Index: the documents of the product
```

*Save, not live yet* stops earlier: only what differs goes to `hive_catalog_product_drafts`, and no event is dispatched. A price, stock or review that changes tells the
website through `OfferChangesInterface`.

## Every day

With `symfony/scheduler` these run by themselves, on the clock of the business; without it, some have [a command for cron](../user/installation.md#6-run-the-worker-and-the-scheduled-commands).

| When | What | Dispatches |
|------|------|------------|
| 03:17 | Submissions past their time go, or become anonymous | |
| 03:43 | Unused carts and prices of products that are gone | |
| 06:00 | Invoices that are overdue since today | `InvoiceOverdueEvent` |
| 06:30 | Reminders of those invoices | `SendStatusMail` |
| 07:00 | The summary of every form that wants one | `SendAdminDigest` |
| Every hour | Uploads of forms nobody finished; mails about stock, carts and reviews | |
| Every 5 minutes | Sales and promotions that begin or end | `ProductsChanged` |
| Monday 04:41 | Compares the tax rates, when switched on | |

To add one of your own, use Symfony's scheduler; the bundle keeps its own schedule, `yiggle_hive`.

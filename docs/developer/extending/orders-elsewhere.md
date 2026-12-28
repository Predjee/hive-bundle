# Orders, stock and prices of another system

> **Who is this for:** developers of a site that sells with Hive while a webshop's back office, an ERP or a till keeps the books.
> **What you will know:** how orders go there, how stock, prices and *sent* come back, and what Hive does for you.

Hive handles the sale: cart, checkout, payment, mails and invoice. The other system is told about each order through its API, so
visitors never leave the site. Use only the parts your system needs ([ADR 065](../../adr/065-hive-sells-the-other-system-is-reached-by-its-api.md)).

WooCommerce is done for you by the package [`yiggle/hive-woocommerce`](../../../packages/hive-woocommerce/README.md). For another system, it is also
the example to copy: about ten small classes that use everything on this page.

| What | Direction | You |
|------|-----------|-----|
| Products | in | Call [`ProductSyncInterface`](products-from-elsewhere.md) |
| [Orders](#orders) | out | Implement `Ordering\Application\Connection\ConnectedOrdersInterface` |
| [Stock](#stock) | in | Call `Catalog\Application\Feed\StockFeedInterface` |
| [Prices](#prices) | in | Call `Shop\Application\Price\PriceFeedInterface` |
| [Sent, with track and trace](#sent) | in | Call `Shop\Application\Fulfilment\OrderHandlingInterface` |

Use the same name for the system everywhere, such as `WooCommerce`: editors see it, and Hive knows by it which orders a stock count
already holds.

```mermaid
flowchart LR
    subgraph Hive["Your site, with Hive"]
        Products
        Orders
        Stock
        Prices
        Sent
    end
    subgraph Other["Webshop back office, ERP or till"]
        OP["Products"]
        OO["Orders"]
        OS["Stock"]
        OPr["Prices"]
        OSe["Sent, tracking"]
    end
    OP -->|ProductSyncInterface| Products
    Orders -->|ConnectedOrdersInterface| OO
    OS -->|StockFeedInterface| Stock
    OPr -->|PriceFeedInterface| Prices
    OSe -->|OrderHandlingInterface| Sent
```

## Orders

```php
// src/Orders/WooCommerceOrders.php
<?php

declare(strict_types=1);

namespace App\Orders;

use Yiggle\Hive\Ordering\Application\Connection\ConnectedOrdersInterface;
use Yiggle\Hive\Ordering\Application\Connection\OrderRefused;
use Yiggle\Hive\Ordering\Application\Connection\OrderReply;
use Yiggle\Hive\Ordering\Application\Connection\OutgoingOrder;

final readonly class WooCommerceOrders implements ConnectedOrdersInterface
{
    public function __construct(
        private WooCommerceClient $shop,
    ) {
    }

    public function name(): string
    {
        return 'WooCommerce';
    }

    public function tell(OutgoingOrder $order, ?string $reference): OrderReply
    {
        $lines = [];
        foreach ($order->order->getLines() as $line) {
            if ($line->getArticleNumber() === null) {
                continue;
            }
            $productId = $this->shop->productId($line->getArticleNumber())
                ?? throw new OrderRefused('Article ' . $line->getArticleNumber() . ' does not exist.');
            $lines[] = ['product_id' => $productId, 'quantity' => $line->getQuantity()];
        }
        if ($lines === []) {
            return OrderReply::notForUs();
        }

        $id = $reference ?? $this->shop->findByHiveId($order->id());
        $id = $this->shop->save($id, $order, $lines);

        return OrderReply::taken($id, $this->shop->adminUrl($id));
    }
}
```

`App\Orders\WooCommerceClient` is your own class around the API. The interface is found by itself; connect several and each is told.

### When it is called

| Moment | `state()` |
|--------|-----------|
| Placed, to be paid later or free of charge | `Placed` |
| Paid | `Paid` |
| Cancelled, when the system knows the order | `Cancelled` |
| Money went back | `PartiallyRefunded` or `Refunded`, with the total in `$order->refunded` |
| Charged back by the bank | `ChargedBack` |
| An editor corrected the delivery address or the email address | As it was, with the new address in `deliverTo()` or `buyer` |

An order waiting for its online payment is not told. You always get the order as it is now, so when *placed* got lost, *paid* alone is
enough. Orders from before you connected the system are left out.

### What Hive takes care of

- **Nothing gets lost.** What has to be told is stored in the same write as the order. After a crash or a restart it still goes out.
- **The visitor never waits.** It runs on the queue; `yiggle:hive:check` tells you which message to route to it. A schedule goes round
  every five minutes for what was missed.
- **Trying again.** After an exception the order comes again after 5, 15 and 45 minutes, then longer, up to once a day.
- **Telling editors.** The order shows where it is known, with a link. After three tries, or at once when you throw `OrderRefused`, it is
  under *To do* with your reason and *Try again now*. `yiggle:hive:check` and the dashboard count them.

### What you take care of

1. **Never make an order twice.** When an answer gets lost, the call comes again without a reference. Store `$order->id()` with the
   order there and look for it first.
2. **Take the amounts as they are.** VAT, discount and delivery are lines of the order with final amounts. Do not let the other
   system calculate them again. When it cannot be stopped, compare its total and throw `OrderRefused` when it differs.
3. **Take over a corrected address.** The same order can come with another address. Store what you sent last, as the WooCommerce bridge does, and
   you overwrite only what changed in Hive, not what somebody changed there.
4. **Lower the stock once.** Many shops lower their stock by the order itself. Bring that stock in with the [feed](#stock) and Hive keeps
   both equal.
5. **Write reasons for editors.** "Article TS-1 does not exist." helps; "HTTP 422" does not.
6. **Give your client a timeout** well under ten minutes; after that another worker takes the order.

## Stock

Tell Hive what the system counts, every few minutes or from its webhook:

```php
$countedAt = $this->clock->now();
$report = $this->stock->recount('WooCommerce', $this->shop->stock(), $countedAt); // ['TS-1' => 12, …]
```

- Hive keeps its own copy, so no page and no order waits for the other system, and it goes on selling while that is down.
- Pass the moment **before** you asked for the numbers. What Hive sold and the system did not know at that moment is taken off, so the same
  unit is not sold twice.
- Editors see the number in grey with the system's name. `release('WooCommerce')` gives it back to them.
- Article numbers the catalogue does not have are in `$report->unknown`.

Between two counts the other system may sell the last one itself. Then the order says it is sold out, and an editor solves it with the
customer. When that may never happen, let the system answer live instead with
[`ConnectedStockInterface`](another-shop.md#the-stock); orders then wait for it.

## Prices

```php
$this->prices->reprice('WooCommerce', $this->shop->prices()); // ['TS-1' => 1995, …], in cents
```

They become prices of Hive's shop: with or without VAT as the business settings say, in the filter, and kept for the lowest price of the last 30 days.
Null takes an item's own price away; a variant then costs what its product does.

## Sent

When the system sends the goods, report it and the customer gets Hive's own mail:

```php
$orderId = $this->orders->orderIdOf('WooCommerce', $webhook->orderNumber);
if ($orderId !== null) {
    $this->handling->move($orderId, FulfilmentState::Sent, $webhook->trackingUrl);
}
```

`$this->orders` is an `Ordering\Application\Connection\OrdersElsewhereInterface`. A webhook that comes twice does nothing the second time.

Does the warehouse send an order in parts? Then report each parcel with what is in it, by article number:

```php
$this->handling->sendPart($orderId, ['MUG-BLUE' => 2], $webhook->trackingUrl);
```

With the last units the order is sent. Your own code hears of a part with `Shop\Domain\Event\OrderParcelSentEvent`.

A warehouse system that comes to ask what it has to send gets it from `Shop\Application\Fulfilment\OrdersToSendInterface`: `waiting()` gives the orders that
may go out, with what is left of each, and `sendGoods()` reports a parcel by the ids of those lines. `PackingSlipsInterface` gives the page that goes in the box,
with what comes later when you say what is in it. What your warehouse could not find goes on the order with a `FulfilmentRemarkInterface`, until everything went out.
When goods leave without a parcel or a state in the shop, a `HandedOverInterface` says so: cancelling then does not propose to put them back in stock.

## On the clock and in the check

- Implement `Shared\Application\Schedule\ScheduledTasksInterface` to read stock and prices every few minutes, on the schedule Hive already runs.
- Implement `Shared\Application\Check\SetupCheckInterface` to say in `yiggle:hive:check` and on the dashboard whether the system answers.

Both are found by themselves.

## A field of your own

Fields you add with [`ItemFieldsInterface`](property-types.md#fields-on-every-sellable-item) can be kept up to date the same way:
`Catalog\Application\Feed\ItemFeedsInterface` finds the items by article number, saves in batches and makes the field read-only.
Call its `guard()` before you store what an editor typed.

## Test it

`tests/Support/Bridge/OutsideOrders.php` in the bundle is a small back office, and `OrdersElsewhereFunctionalTest` shows what a bridge has to
stand: no answer, an answer that gets lost, a refusal, an order it has nothing to do with, and a refund.
`FeedsFunctionalTest` does so for stock, prices and *sent*. `WooCommerceFunctionalTest` runs against a real WooCommerce in Docker.

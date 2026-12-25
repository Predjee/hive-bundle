# Orders in another system

> **Who is this for:** developers whose orders also have to be in the back office of a webshop, an ERP or a till.
> **What you will know:** the one class that takes, what Hive does for you, and how to test it.

Hive handles the sale: cart, checkout, payment, mails and invoice. The other system is told about each order through its API, so
visitors never leave the site ([ADR 065](../../adr/065-hive-sells-the-other-system-is-reached-by-its-api.md)).

## The class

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

    public function key(): string
    {
        return 'woocommerce';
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

## When it is called

| Moment | `state()` |
|--------|-----------|
| Placed, to be paid later or free of charge | `Placed` |
| Paid | `Paid` |
| Cancelled, when the system knows the order | `Cancelled` |
| Money went back | `PartiallyRefunded` or `Refunded`, with the total in `$order->refunded` |
| Charged back by the bank | `ChargedBack` |

An order waiting for its online payment is not told. You always get the order as it is now, so when *placed* got lost, *paid* alone is
enough. Orders from before you connected the system are left out.

## What Hive takes care of

- **Nothing gets lost.** What has to be told is stored in the same write as the order. After a crash or a restart it still goes out.
- **The visitor never waits.** It runs on the queue; `yiggle:hive:check` tells you which message to route to it. A schedule goes round
  every five minutes for what was missed.
- **Trying again.** After an exception the order comes again after 5, 15 and 45 minutes, then longer, up to once a day.
- **Telling editors.** The order shows where it is known, with a link. After three tries, or at once when you throw `OrderRefused`, it is
  under *To do* with your reason and *Try again now*. `yiggle:hive:check` and the dashboard count them.

## What you take care of

1. **Never make an order twice.** When an answer gets lost, the call comes again without a reference. Store `$order->id()` with the
   order there and look for it first.
2. **Take the amounts as they are.** VAT, discount and delivery are lines of the order with final amounts. Do not let the other
   system calculate them again.
3. **Lower the stock once.** Many shops lower their stock by the order itself. Then only read it: leave `take()` and
   `putBack()` of your [`ConnectedStockInterface`](another-shop.md#the-stock) empty.
4. **Write reasons for editors.** "Article TS-1 does not exist." helps; "HTTP 422" does not.
5. **Give your client a timeout** well under ten minutes; after that another worker takes the order.

## Test it

`tests/Support/Bridge/OutsideOrders.php` in the bundle is a small back office, and `OrdersElsewhereFunctionalTest` shows what a bridge has to
stand: no answer, an answer that gets lost, a refusal, an order it has nothing to do with, and a refund.

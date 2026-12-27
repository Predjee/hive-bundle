# Orders to pick from another shop

[Order picking](../../user/picking.md) needs no shop of Hive's. It asks every service with `OrdersToPickInterface` for orders, so a warehouse can send those
of our shop, of WooCommerce and of your ERP from one screen. Paths are below `Yiggle\Hive\Picking\Application\`.

| Type | For |
| --- | --- |
| `Orders\OrdersToPickInterface` | What waits, what is left of an order, and what to do when its box is packed. Implement it; autoconfiguration does the rest. |
| `Orders\PrintsForBoxesInterface` | Also a packing slip or label of your own. Without it a box gets a plain packing slip. |
| `Orders\OrderToPick`, `GoodsToPick`, `Destination`, `Clues`, `PackedBox` | What goes in and out. |
| `Orders\OrdersOutOfReach` | Throw it when the other system gives no answer. Rounds go on, and the screen says whose orders are missing. |
| `Items\ItemsInterface` | What products look like and what is in a set. The catalogue answers when it is on; alias it to your own PIM otherwise. |
| `Shelf\ShelfPlacesInterface` | Where products lie. Alias it to a warehouse system that knows. |

With only this on, a site has order picking and nothing else:

```yaml
# config/packages/yiggle_hive.yaml
yiggle_hive:
    picking:
        enabled: true
```

```mermaid
flowchart LR
    Shop["Shop of Hive"] --> I["OrdersToPickInterface"]
    Woo["WooCommerce"] --> I
    ERP["Your ERP"] --> I
    I --> Screen["One list, one round"]
    Screen -->|"a box is packed"| I
```

## An ERP

```php
use Yiggle\Hive\Picking\Application\Orders\Clues;
use Yiggle\Hive\Picking\Application\Orders\Destination;
use Yiggle\Hive\Picking\Application\Orders\GoodsToPick;
use Yiggle\Hive\Picking\Application\Orders\OrdersToPickInterface;
use Yiggle\Hive\Picking\Application\Orders\OrderToPick;
use Yiggle\Hive\Picking\Application\Orders\PackedBox;

final readonly class ErpOrders implements OrdersToPickInterface
{
    public function __construct(private ErpClient $erp)
    {
    }

    public function key(): string
    {
        return 'erp';
    }

    public function waiting(int $limit): array
    {
        return array_map($this->order(...), $this->erp->openOrders($limit));
    }

    public function ofOrders(array $orderIds): array
    {
        return array_column(array_map($this->order(...), $this->erp->openOrdersWith($orderIds)), null, 'id');
    }

    public function send(string $orderId, PackedBox $box): void
    {
        $this->erp->ship($orderId, $box->units, $box->trackingUrl);
    }

    private function order(ErpOrder $order): OrderToPick
    {
        return new OrderToPick(
            $order->id,
            $order->number,
            $order->date,
            array_map(static fn (ErpLine $line): GoodsToPick => new GoodsToPick($line->id, $line->text, $line->open, new Clues(articleNumber: $line->sku, place: $line->bin)), $order->lines),
            new Destination($order->name, $order->addressLines, $order->carrier),
        );
    }
}
```

- **Only what may go out.** An order that waits for its payment is not in `waiting()`, and one that is sent or cancelled is no longer in `ofOrders()`: whoever
  picks then reads that it is not needed any more.
- `ofOrders()` is asked after every tick on the list. Keep the answer for half a minute when it comes over the network.
- With an article number our [catalogue](products-from-elsewhere.md) has, its picture, barcode and shelf place show by themselves. `Clues` is for the rest.
- `send()` gets what is in the box. When part of an order cannot go, throw a `DomainException` with a sentence for whoever packs.

The package `yiggle/hive-woocommerce` does this for WooCommerce, with `picking: true`.

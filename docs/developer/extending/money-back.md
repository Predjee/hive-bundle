# Send money of an order back

`Ordering\Application\Refund\MoneyOfOrdersInterface` refunds a part of an order from your own code, as Hive's [returns](../../user/returns.md) do: a service that was not given, a repair instead of a
new product.

```php
use Yiggle\Hive\Ordering\Application\Refund\MoneyOfOrdersInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

final readonly class CourseCancelled
{
    public function __construct(
        private MoneyOfOrdersInterface $money,
    ) {
    }

    public function refund(OrderInterface $order, string $courseId): void
    {
        foreach ($this->money->itemsOf($order) as $item) {
            if ($item->label === 'Workshop' && $item->left > 0 && $this->money->canGoBack($order)) {
                $this->money->sendBack($order, [$item->position => $item->left], 'course-' . $courseId);
            }
        }
    }
}
```

- `itemsOf()` gives what was paid for, with the units whose money did not go back yet. A position is one line of the receipt.
- `worth()` says what the customer would get, and refunds nothing.
- `sendBack()` takes a key of yours. The same key never pays twice, so repeat a call that failed as it was. It returns `false` while the payment provider works on it; listen to
  `OrderRefundedEvent` to know when the money went, and to `OrderRefundFailedEvent` for when the provider refuses it later. The same key then tries again, as a new refund.
- The customer gets the refund mail and a credit note as with any refund. `RefundNotPossible` says why not, in a sentence for an editor.

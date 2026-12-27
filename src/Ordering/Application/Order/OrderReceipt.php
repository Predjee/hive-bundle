<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Order;

use Yiggle\Hive\Form\Domain\Receipt\BuyerKind;
use Yiggle\Hive\Form\Domain\Receipt\Receipt;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLine;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLineContext;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLineGoods;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLineOrigin;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLineUnit;
use Yiggle\Hive\Form\Domain\Vat\VatPart;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineKind;

/**
 * Lines sharing a position are one receipt line.
 *
 * @internal
 */
final class OrderReceipt
{
    public static function of(OrderInterface $order): Receipt
    {
        $positions = [];
        foreach ($order->getLines() as $line) {
            $positions[$line->getPosition()][] = $line;
        }
        ksort($positions);

        return new Receipt(
            array_values(array_map(self::receiptLine(...), $positions)),
            $order->getTotal()->minor,
            $order->getCurrency(),
            BuyerKind::fromBusiness($order->getCustomer()->business),
        );
    }

    /**
     * @param non-empty-list<OrderLineInterface> $lines
     */
    private static function receiptLine(array $lines): ReceiptLine
    {
        $first = $lines[0];
        $vatParts = [];
        foreach ($lines as $line) {
            $tax = $line->getTaxDecision();
            if ($tax !== null) {
                $vatParts[] = new VatPart($tax, $line->getGrossMinor(), $line->getTaxMinor());
            }
        }
        $discount = $first->getKind() === OrderLineKind::Discount;

        return new ReceiptLine(
            $first->getLabel(),
            array_sum(array_map(static fn (OrderLineInterface $line): int => $line->getGrossMinor(), $lines)),
            context: new ReceiptLineContext(description: $first->getDescription(), groupKey: $first->getGroupKey(), groupTitle: $first->getGroupTitle(), itemTitle: $first->getItemTitle(), goods: new ReceiptLineGoods($first->getArticleNumber(), $first->getCustomerText(), $first->getContents())),
            vatParts: $vatParts,
            unit: new ReceiptLineUnit(quantity: $discount ? 1 : $first->getQuantity(), minor: $discount ? null : $first->getUnitPriceMinor(), includesVat: $first->isUnitPriceIncludingTax()),
            origin: new ReceiptLineOrigin(sourceField: $first->getSourceField(), sourceKey: $first->getSourceKey(), sourceOption: $discount ? null : $first->getSourceOption(), discountCode: $discount ? $first->getSourceOption() : null, itemReference: $first->getItemReference()),
        );
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Order;

use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLine;
use Yiggle\Hive\Ordering\Domain\Model\OrderLine;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineAmounts;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineKind;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineOrigin;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineText;

/**
 * Recalculates nothing, so the order equals what the customer saw to the cent. A receipt line under several tax
 * decisions (a discount) becomes a line per decision plus one for the part without VAT, all at the receipt line's
 * position.
 *
 * @internal
 */
final class OrderLineFactory
{
    private const string NO_RATE = '';

    /**
     * @return list<OrderLine>
     */
    public static function fromReceipt(ReceiptInterface $receipt): array
    {
        $lines = [];
        foreach (array_values($receipt->getLines()) as $position => $line) {
            array_push($lines, ...self::linesOf($position, $line));
        }
        self::shareDiscounts($lines);

        return $lines;
    }

    /**
     * @return list<OrderLine>
     */
    private static function linesOf(int $position, ReceiptLine $line): array
    {
        $pieces = [];
        $rest = $line->amountMinor;
        foreach ($line->vatParts as $part) {
            $pieces[] = [$part->tax, $part->grossMinor, $part->vatMinor];
            $rest -= $part->grossMinor;
        }
        if ($rest !== 0 || $pieces === []) {
            $pieces[] = [null, $rest, 0];
        }

        $kind = $line->isDiscount() ? OrderLineKind::Discount : OrderLineKind::Item;
        $text = new OrderLineText($line->label, $line->description, $line->groupKey, $line->groupTitle, $line->itemTitle);
        $origin = new OrderLineOrigin($line->sourceField, $line->sourceKey, $line->discountCode ?? $line->sourceOption, $line->itemReference);
        $single = \count($pieces) === 1;

        return array_map(
            static fn (array $piece): OrderLine => new OrderLine($position, $kind, $text, self::amounts($line, $piece[1], $piece[2], $single), $piece[0], $origin),
            $pieces,
        );
    }

    /**
     * A line split over tax decisions shows each part as one piece at its own gross amount.
     */
    private static function amounts(ReceiptLine $line, int $grossMinor, int $taxMinor, bool $single): OrderLineAmounts
    {
        return new OrderLineAmounts(
            quantity: $single ? $line->quantity : 1,
            unitPriceMinor: $single ? $line->unitPriceMinor() : $grossMinor,
            unitPriceIncludesTax: $single ? $line->unitIncludesVat : true,
            netMinor: $grossMinor - $taxMinor,
            taxMinor: $taxMinor,
            grossMinor: $grossMinor,
        );
    }

    /**
     * In proportion to the items under its tax decision; the last item takes the rounding rest, so the shares add up to
     * the discount exactly.
     *
     * @param list<OrderLine> $lines
     */
    private static function shareDiscounts(array $lines): void
    {
        $items = array_values(array_filter($lines, static fn (OrderLine $line): bool => $line->getKind() === OrderLineKind::Item));
        $shares = array_fill(0, \count($items), 0);

        foreach ($lines as $discount) {
            if ($discount->getKind() !== OrderLineKind::Discount) {
                continue;
            }
            $rate = $discount->getTaxDecision()?->key() ?? self::NO_RATE;
            $atRate = array_filter($items, static fn (OrderLine $item): bool => ($item->getTaxDecision()?->key() ?? self::NO_RATE) === $rate);
            $base = array_sum(array_map(static fn (OrderLine $item): int => $item->getGrossMinor(), $atRate));
            if ($base <= 0) {
                continue;
            }

            $amount = -$discount->getGrossMinor();
            $assigned = 0;
            $last = array_key_last($atRate);
            foreach ($atRate as $index => $item) {
                $share = $index === $last ? $amount - $assigned : intdiv($amount * $item->getGrossMinor() + intdiv($base, 2), $base);
                $assigned += $share;
                $shares[$index] += $share;
            }
        }

        foreach ($items as $index => $item) {
            $item->shareDiscount($shares[$index]);
        }
    }
}

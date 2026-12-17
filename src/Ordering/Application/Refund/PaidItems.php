<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Refund;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineKind;

/**
 * What the customer paid for each item of an order after the discount, gross and VAT. Discounts are spread the way
 * OrderLineFactory spreads them, so a refund matches the order.
 *
 * @internal
 */
final class PaidItems
{
    private function __construct()
    {
    }

    /**
     * @return array<int, array{id: int, line: OrderLineInterface, grossMinor: int, taxMinor: int}>
     */
    public static function of(OrderInterface $order): array
    {
        $lines = [];
        foreach ($order->getLines() as $line) {
            $id = $line->getId();
            if ($line->getKind() === OrderLineKind::Item && $id !== null) {
                $lines[$id] = $line;
            }
        }
        $discounts = self::discountShares($order, $lines);

        $items = [];
        foreach ($lines as $id => $line) {
            $items[$id] = [
                'id' => $id,
                'line' => $line,
                'grossMinor' => $line->getGrossMinor() + ($discounts[$id]['grossMinor'] ?? 0),
                'taxMinor' => $line->getTaxMinor() + ($discounts[$id]['taxMinor'] ?? 0),
            ];
        }

        return $items;
    }

    /**
     * Half away from zero, like the discount split for positive amounts.
     */
    public static function proportion(int $total, int $part, int $base): int
    {
        $rounded = intdiv(abs($total) * $part + intdiv($base, 2), $base);

        return $total < 0 ? -$rounded : $rounded;
    }

    /**
     * Amounts are negative.
     *
     * @param array<int, OrderLineInterface> $items
     *
     * @return array<int, array{grossMinor: int, taxMinor: int}>
     */
    private static function discountShares(OrderInterface $order, array $items): array
    {
        $shares = [];
        foreach ($order->getLines() as $discount) {
            if ($discount->getKind() !== OrderLineKind::Discount) {
                continue;
            }
            $key = $discount->getTaxDecision()?->key();
            $atRate = array_filter($items, static fn (OrderLineInterface $item): bool => $item->getTaxDecision()?->key() === $key);
            $base = array_sum(array_map(static fn (OrderLineInterface $item): int => $item->getGrossMinor(), $atRate));
            if ($base <= 0) {
                continue;
            }
            foreach ([
                'grossMinor' => $discount->getGrossMinor(),
                'taxMinor' => $discount->getTaxMinor(),
            ] as $amount => $total) {
                $shares = self::spread($shares, $atRate, $amount, $total, $base);
            }
        }

        return $shares;
    }

    /**
     * The last item takes what rounding left, so the shares add up to the discount.
     *
     * @param array<int, array{grossMinor: int, taxMinor: int}> $shares
     * @param array<int, OrderLineInterface>                     $atRate
     * @param 'grossMinor'|'taxMinor'                            $amount
     *
     * @return array<int, array{grossMinor: int, taxMinor: int}>
     */
    private static function spread(array $shares, array $atRate, string $amount, int $total, int $base): array
    {
        $assigned = 0;
        $last = array_key_last($atRate);
        foreach ($atRate as $id => $item) {
            $share = $id === $last ? $total - $assigned : self::proportion($total, $item->getGrossMinor(), $base);
            $assigned += $share;
            $shares[$id] ??= [
                'grossMinor' => 0,
                'taxMinor' => 0,
            ];
            $shares[$id][$amount] += $share;
        }

        return $shares;
    }
}

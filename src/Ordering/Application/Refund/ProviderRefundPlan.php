<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Refund;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * A refund of an amount rather than of units, as made at the payment provider.
 *
 * @internal
 */
final class ProviderRefundPlan
{
    /**
     * Such as a partial refund made at the provider. Spread over the items in proportion to what is left of each, VAT
     * lowered the same way; no unit goes back, so the lines carry quantity 0. An amount that covers what is left
     * refunds everything.
     *
     * @param list<RefundInterface> $earlier the order's earlier refunds; failed ones and those of extra payments are ignored
     * @throws RefundNotPossible
     */
    public static function of(OrderInterface $order, array $earlier, int $amountMinor): RefundPlan
    {
        if (! $order->getState()->hasRefundableMoney()) {
            throw RefundNotPossible::because(RefundNotPossible::NOT_PAID);
        }
        $left = RefundCalculator::leftMinor($order, $earlier);
        if ($amountMinor <= 0 || $left <= 0) {
            throw RefundNotPossible::because(RefundNotPossible::NOTHING_SELECTED);
        }
        if ($amountMinor >= $left) {
            return RefundCalculator::plan($order, $earlier, null);
        }

        $open = array_filter(RefundCalculator::openAmounts(PaidItems::of($order), $earlier), static fn (array $item): bool => $item['grossMinor'] > 0);
        if ($open === []) {
            throw RefundNotPossible::because(RefundNotPossible::MORE_THAN_LEFT);
        }

        return new RefundPlan(new Money($amountMinor, $order->getCurrency()), self::spread($open, $amountMinor), false);
    }

    /**
     * What a provider refunded that no refund of the bundle covers yet.
     *
     * @param list<RefundInterface> $earlier
     * @param int|null              $refundedAtProviderMinor the provider's running total for the payment; null for all of it
     */
    public static function unreportedMinor(OrderInterface $order, array $earlier, ?int $refundedAtProviderMinor): int
    {
        $left = RefundCalculator::leftMinor($order, $earlier);

        return $refundedAtProviderMinor === null ? $left : $refundedAtProviderMinor - ($order->getTotal()->minor - $left);
    }

    /**
     * In proportion to what is open of each item; the last takes the rounding rest.
     *
     * @param non-empty-array<int, array{grossMinor: int, taxMinor: int}> $open
     * @return list<array{line: int, quantity: int, grossMinor: int, taxMinor: int}>
     */
    private static function spread(array $open, int $amountMinor): array
    {
        $base = array_sum(array_column($open, 'grossMinor'));
        $last = array_key_last($open);
        $lines = [];
        $assigned = 0;
        foreach ($open as $id => $item) {
            $gross = $id === $last ? $amountMinor - $assigned : PaidItems::proportion($amountMinor, $item['grossMinor'], $base);
            $assigned += $gross;
            if ($gross !== 0) {
                $lines[] = [
                    'line' => $id,
                    'quantity' => 0,
                    'grossMinor' => $gross,
                    'taxMinor' => PaidItems::proportion($item['taxMinor'], $gross, $item['grossMinor']),
                ];
            }
        }

        return $lines;
    }
}

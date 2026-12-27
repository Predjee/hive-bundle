<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

use Yiggle\Hive\Shop\Domain\Model\Promotion;

/**
 * Which units of a cart cost less by promotions. Units of different products count together; the cheapest are the ones for less. Each unit
 * counts for one promotion. The promotion that saves the customer most goes first, and of two that save the same the one that needs fewer units.
 *
 * @internal
 */
final readonly class PromotedCart
{
    /**
     * @param list<Promotion>   $promotions those that count now, for this customer
     * @param list<UnitsInCart> $lines
     *
     * @return list<PromotedUnits>
     */
    public static function of(array $promotions, array $lines): array
    {
        usort($lines, static fn (UnitsInCart $one, UnitsInCart $other): int => $one->price->minor <=> $other->price->minor);
        $left = array_map(static fn (UnitsInCart $line): int => $line->units, $lines);
        $given = [];
        while ($promotions !== []) {
            $plans = array_map(static fn (Promotion $promotion): array => self::plan($promotion, $lines, $left), $promotions);
            $savings = array_map(static fn (Promotion $promotion, array $plan): array => [self::saving($promotion, $lines, $plan), -array_sum($plan) * $promotion->getEvery()], $promotions, $plans);
            if (max($savings)[0] <= 0) {
                break;
            }
            $best = array_search(max($savings), $savings, true);
            $promotion = $promotions[$best];
            foreach ($plans[$best] as $index => $units) {
                $given[] = new PromotedUnits($lines[$index]->itemId, $units, $promotion);
            }
            $left = self::without($promotion, $lines, $left, $plans[$best]);
            unset($promotions[$best]);
            $promotions = array_values($promotions);
        }

        return $given;
    }

    /**
     * @param list<UnitsInCart> $lines cheapest first
     * @param array<int, int>   $left  units by line that no promotion counted yet
     *
     * @return array<int, int> units for less, by line
     */
    private static function plan(Promotion $promotion, array $lines, array $left): array
    {
        $covered = array_filter($left, static fn (int $units, int $index): bool => $units > 0 && $promotion->covers($lines[$index]->productId, $lines[$index]->collections), \ARRAY_FILTER_USE_BOTH);

        return self::take($covered, intdiv(array_sum($covered), $promotion->getEvery()));
    }

    /**
     * @param list<UnitsInCart> $lines
     * @param array<int, int>   $plan
     */
    private static function saving(Promotion $promotion, array $lines, array $plan): int
    {
        return array_sum(array_map(static fn (int $index, int $units): int => $units * ($lines[$index]->price->minor - $promotion->priceOf($lines[$index]->price)->minor), array_keys($plan), $plan));
    }

    /**
     * Without the units for less and those bought for them, the dearest first, so the cheapest are left for another promotion.
     *
     * @param list<UnitsInCart> $lines
     * @param array<int, int>   $left
     * @param array<int, int>   $plan
     *
     * @return array<int, int>
     */
    private static function without(Promotion $promotion, array $lines, array $left, array $plan): array
    {
        $rest = array_map(static fn (int $index, int $units): int => $units - ($plan[$index] ?? 0), array_keys($left), $left);
        $covered = array_filter($rest, static fn (int $units, int $index): bool => $units > 0 && $promotion->covers($lines[$index]->productId, $lines[$index]->collections), \ARRAY_FILTER_USE_BOTH);
        foreach (self::take(array_reverse($covered, true), array_sum($plan) * ($promotion->getEvery() - 1)) as $index => $units) {
            $rest[$index] -= $units;
        }

        return $rest;
    }

    /**
     * @param array<int, int> $from
     *
     * @return array<int, int> as many units, from the first on
     */
    private static function take(array $from, int $units): array
    {
        $taken = [];
        foreach ($from as $index => $available) {
            $taken[$index] = min($available, $units - array_sum($taken));
        }

        return array_filter($taken);
    }
}

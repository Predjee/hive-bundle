<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

use Yiggle\Hive\Shop\Domain\Model\Promotion;

/**
 * Which promotions give a cart more once it holds one unit more of something that is in it.
 *
 * @internal
 */
final readonly class OneMoreUnit
{
    /**
     * @param list<Promotion>   $promotions those that count now, for this customer
     * @param list<UnitsInCart> $lines
     * @param list<string>      $available  the items of which there is another one
     *
     * @return list<Promotion>
     */
    public static function gives(array $promotions, array $lines, array $available): array
    {
        $now = PromotedCart::of($promotions, $lines);
        $gaining = [];
        foreach ($available as $itemId) {
            $then = PromotedCart::of($promotions, array_map(static fn (UnitsInCart $line): UnitsInCart => $line->itemId === $itemId ? $line->withOneMore() : $line, $lines));
            if (self::saving($then, $lines) > self::saving($now, $lines)) {
                array_push($gaining, ...array_filter($promotions, static fn (Promotion $promotion): bool => self::units($then, $promotion) > self::units($now, $promotion)));
            }
        }

        return array_values(array_filter($promotions, static fn (Promotion $promotion): bool => \in_array($promotion, $gaining, true)));
    }

    /**
     * @param list<PromotedUnits> $given
     * @param list<UnitsInCart>   $lines
     */
    private static function saving(array $given, array $lines): int
    {
        $prices = array_column(array_map(static fn (UnitsInCart $line): array => [$line->itemId, $line->price], $lines), 1, 0);

        return array_sum(array_map(static fn (PromotedUnits $units): int => $units->units * ($prices[$units->itemId]->minor - $units->promotion->priceOf($prices[$units->itemId])->minor), $given));
    }

    /**
     * @param list<PromotedUnits> $given
     */
    private static function units(array $given, Promotion $promotion): int
    {
        return array_sum(array_map(static fn (PromotedUnits $units): int => $units->promotion === $promotion ? $units->units : 0, $given));
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Promotion;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Shop\Application\Cart\ReducedUnits;
use Yiggle\Hive\Shop\Application\Cart\SellableItem;
use Yiggle\Hive\Shop\Application\Price\Coverage;
use Yiggle\Hive\Shop\Domain\Model\Promotion;
use Yiggle\Hive\Shop\Domain\PromotedCart;
use Yiggle\Hive\Shop\Domain\Repository\PromotionRepositoryInterface;
use Yiggle\Hive\Shop\Domain\UnitsInCart;

/**
 * What promotions give, in a cart and as words beside a price.
 *
 * @internal
 */
final readonly class Promotions
{
    public function __construct(
        private PromotionRepositoryInterface $promotions,
        private Coverage $coverage,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param array<string, SellableItem> $items by item id, at what one costs for the units in the cart
     * @param array<string, int>          $units by item id
     *
     * @return array<string, list<ReducedUnits>> by item id
     */
    public function inCart(array $items, array $units, string $locale): array
    {
        $counting = $this->coverage->forVisitor($this->on());
        if ($counting === [] || $items === []) {
            return [];
        }
        $collections = $this->coverage->collections($counting, array_values(array_unique(array_map(static fn (SellableItem $item): string => $item->product->id(), $items))));
        $lines = array_map(static fn (SellableItem $item): UnitsInCart => new UnitsInCart($item->id, $item->product->id(), $units[$item->id], $item->price, $collections[$item->product->id()] ?? []), array_values($items));
        $reduced = [];
        foreach (PromotedCart::of($counting, $lines) as $given) {
            $reduced[$given->itemId][] = new ReducedUnits($given->units, $given->promotion->priceOf($items[$given->itemId]->price), $given->promotion->getNames()->shownIn($locale));
        }

        return $reduced;
    }

    /**
     * @param list<string> $productIds
     *
     * @return array<string, list<string>> what they are called, by product
     */
    public function namesForEverybody(array $productIds, string $locale): array
    {
        return $this->names(Coverage::forEverybody($this->on()), $productIds, $locale);
    }

    /**
     * @param list<string> $productIds
     *
     * @return array<string, list<string>>
     */
    public function namesForVisitor(array $productIds, string $locale): array
    {
        return $this->names($this->coverage->forVisitor($this->on()), $productIds, $locale);
    }

    /**
     * Whether some visitors get another than everybody.
     */
    public function differPerVisitor(): bool
    {
        return Coverage::differ($this->on());
    }

    /**
     * @param list<Promotion> $counting
     * @param list<string>    $productIds
     *
     * @return array<string, list<string>>
     */
    private function names(array $counting, array $productIds, string $locale): array
    {
        $collections = $this->coverage->collections($counting, $productIds);
        $names = [];
        foreach ($counting === [] ? [] : $productIds as $productId) {
            $about = array_filter($counting, static fn (Promotion $promotion): bool => $promotion->covers($productId, $collections[$productId] ?? []));
            $names[$productId] = array_values(array_map(static fn (Promotion $promotion): string => $promotion->getNames()->shownIn($locale), $about));
        }

        return $names;
    }

    /**
     * @return list<Promotion>
     */
    private function on(): array
    {
        return $this->promotions->on($this->clock->now());
    }
}

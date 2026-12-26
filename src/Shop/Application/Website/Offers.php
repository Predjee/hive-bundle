<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Website;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\Price\Prices;
use Yiggle\Hive\Shop\Domain\PriceHistory;

/**
 * The offers of products as the website shows them; a product nobody can order has none.
 *
 * @internal
 */
final readonly class Offers
{
    public function __construct(
        private Prices $prices,
        private ClockInterface $clock,
        private UnitPrices $unitPrices,
    ) {
    }

    /**
     * @param list<ProductView> $products
     *
     * @return array<string, Offer> by product id
     */
    public function ofAll(array $products): array
    {
        $histories = $this->prices->histories(array_map(static fn (ProductView $product): string => $product->id(), $products));
        $offers = [];
        foreach ($products as $product) {
            $offer = $this->from($histories[$product->id()], self::items($product));
            if ($offer !== null) {
                $offers[$product->id()] = $offer;
            }
        }

        return $offers;
    }

    /**
     * Of the variant the visitor chose, else of the product.
     */
    public function of(ProductView $product, ?ProductView $variant): ?Offer
    {
        return $this->from($this->prices->histories([$product->id()])[$product->id()], self::items($variant ?? $product));
    }

    /**
     * @param array<string, ProductView> $items
     */
    private function from(PriceHistory $history, array $items): ?Offer
    {
        $now = $this->clock->now();
        $prices = [];
        foreach (array_keys($items) as $itemId) {
            $price = $history->of($itemId, $now);
            if ($price !== null) {
                $prices[$itemId] = $price->minor;
            }
        }
        if ($prices === []) {
            return null;
        }
        $lowest = new Money(min($prices), $this->prices->currency->code);
        $cheapest = array_keys($prices, $lowest->minor, true);

        return new Offer($lowest, max($prices) > $lowest->minor, $this->before($history, $cheapest), $this->unitPrices->of($lowest, $items[$cheapest[0]]), $this->isInSale($history, $cheapest[0]) ? $history->saleAt($now)?->getEndsAt() : null);
    }

    private function isInSale(PriceHistory $history, string $itemId): bool
    {
        $now = $this->clock->now();

        return $history->of($itemId, $now)?->minor !== $history->regular($itemId, $now)?->minor;
    }

    /**
     * The least of the reductions, so variants at one price never promise more than each of them gives.
     *
     * @param list<string> $itemIds
     */
    private function before(PriceHistory $history, array $itemIds): ?Money
    {
        $lowest = null;
        foreach ($itemIds as $itemId) {
            $before = $history->before($itemId, $this->clock->now());
            if ($before === null) {
                return null;
            }
            $lowest = $lowest === null || $before->minor < $lowest->minor ? $before : $lowest;
        }

        return $lowest;
    }

    /**
     * @return array<string, ProductView> what a visitor can order of it, by item
     */
    private static function items(ProductView $shown): array
    {
        $items = $shown->items();

        return array_combine(array_map(static fn (ProductView $item): string => $item->itemId(), $items), $items);
    }
}

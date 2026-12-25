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
            $offer = $this->from($histories[$product->id()], self::itemIds($product));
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
        return $this->from($this->prices->histories([$product->id()])[$product->id()], $variant === null ? self::itemIds($product) : self::itemIds($variant));
    }

    /**
     * @param list<string> $itemIds
     */
    private function from(PriceHistory $history, array $itemIds): ?Offer
    {
        $now = $this->clock->now();
        $prices = [];
        foreach ($itemIds as $itemId) {
            $price = $history->of($itemId, $now);
            if ($price !== null) {
                $prices[$itemId] = $price->minor;
            }
        }
        if ($prices === []) {
            return null;
        }
        $lowest = min($prices);

        return new Offer(new Money($lowest, $this->prices->currency->code), max($prices) > $lowest, $this->before($history, array_keys($prices, $lowest, true)));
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
     * @return list<string> what a visitor can order of it
     */
    private static function itemIds(ProductView $shown): array
    {
        if ($shown->identity->variantId !== null) {
            return [$shown->identity->variantId];
        }

        return $shown->identity->axes === [] ? [$shown->id()] : array_values(array_filter(array_map(static fn (ProductView $variant): ?string => $variant->identity->variantId, $shown->shownVariants())));
    }
}

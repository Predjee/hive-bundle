<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Website;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\Price\Agreements;
use Yiggle\Hive\Shop\Application\Price\Prices;
use Yiggle\Hive\Shop\Domain\AgreedPrices;
use Yiggle\Hive\Shop\Domain\ItemPrice;
use Yiggle\Hive\Shop\Domain\PriceHistory;
use Yiggle\Hive\Shop\Domain\PriceStep;

/**
 * The offers of products as the website shows them; a product nobody can order has none.
 *
 * @internal
 */
final readonly class Offers
{
    public function __construct(
        private Prices $prices,
        private Agreements $agreements,
        private ClockInterface $clock,
        private UnitPrices $unitPrices,
    ) {
    }

    /**
     * @param list<ProductView> $products
     * @param AgreedPrices|null $agreed   what counts for whom it is shown to; for everybody when nothing is said
     *
     * @return array<string, Offer> by product id
     */
    public function ofAll(array $products, ?AgreedPrices $agreed = null): array
    {
        $productIds = array_map(static fn (ProductView $product): string => $product->id(), $products);
        $histories = $this->prices->histories($productIds);
        $agreed ??= $this->agreements->forEverybody($productIds);
        $offers = [];
        foreach ($products as $product) {
            $offer = $this->from($histories[$product->id()], $agreed, $product->id(), self::items($product));
            if ($offer !== null) {
                $offers[$product->id()] = $offer;
            }
        }

        return $offers;
    }

    /**
     * Each thing that can be ordered on its own, for a list that names every variant.
     *
     * @param list<ProductView> $products
     *
     * @return array<string, Offer> by item id
     */
    public function ofItems(array $products): array
    {
        $productIds = array_map(static fn (ProductView $product): string => $product->id(), $products);
        $histories = $this->prices->histories($productIds);
        $agreed = $this->agreements->forEverybody($productIds);
        $offers = [];
        foreach ($products as $product) {
            foreach (self::items($product) as $itemId => $item) {
                $offers[$itemId] = $this->from($histories[$product->id()], $agreed, $product->id(), [
                    $itemId => $item,
                ]);
            }
        }

        return array_filter($offers);
    }

    /**
     * Of the variant the visitor chose, else of the product.
     */
    public function of(ProductView $product, ?ProductView $variant, ?AgreedPrices $agreed = null): ?Offer
    {
        $id = $product->id();

        return $this->from($this->prices->histories([$id])[$id], $agreed ?? $this->agreements->forEverybody([$id]), $id, self::items($variant ?? $product));
    }

    /**
     * @param array<string, ProductView> $items
     */
    private function from(PriceHistory $history, AgreedPrices $agreed, string $productId, array $items): ?Offer
    {
        $now = $this->clock->now();
        $prices = array_filter(array_combine(array_keys($items), array_map(static fn (string $itemId): ?ItemPrice => $agreed->of($history, $productId, $itemId, $now), array_keys($items))));
        if ($prices === []) {
            return null;
        }
        $amounts = array_map(static fn (ItemPrice $price): int => $price->one->minor, $prices);
        $lowest = new Money(min($amounts), $this->prices->currency->code);
        $cheapest = array_keys($amounts, $lowest->minor, true);
        // An agreed price is no reduction of the one before it, so nothing is said about that.
        $isPublic = $history->of($cheapest[0], $now)?->minor === $lowest->minor;

        return new Offer(
            $lowest,
            max($amounts) > $lowest->minor,
            $isPublic ? $this->before($history, $cheapest) : null,
            $this->unitPrices->of($lowest, $items[$cheapest[0]]),
            $isPublic && $this->isInSale($history, $cheapest[0]) ? $history->saleAt($now)?->getEndsAt() : null,
            self::steps($prices),
        );
    }

    /**
     * @param non-empty-array<string, ItemPrice> $prices
     *
     * @return list<PriceStep> none when an item would cost something else than another
     */
    private static function steps(array $prices): array
    {
        $first = $prices[array_key_first($prices)];

        return array_all($prices, static fn (ItemPrice $price): bool => $price->amounts() === $first->amounts()) ? $first->steps : [];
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

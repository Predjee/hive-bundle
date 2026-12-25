<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewBuilder;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Shop\Application\Price\Prices;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;

/**
 * What is for sale now: shown on the website in the language, with a price. Everything a cart shows or orders is
 * looked up here, never taken from the browser.
 *
 * @internal
 */
final readonly class SellableItems
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private ProductViewBuilder $views,
        private Prices $prices,
        private ShopAvailability $availability,
        private ClockInterface $clock,
    ) {
    }

    public function one(string $productId, string $itemId, string $locale): ?SellableItem
    {
        return $this->all([
            $itemId => $productId,
        ], $locale)[$itemId] ?? null;
    }

    /**
     * @param array<string, string> $items    product id by item id
     * @param string|null           $ownOrder the submission of the cart's earlier order
     *
     * @return array<string, SellableItem> by item id; one that is not for sale is left out
     */
    public function all(array $items, string $locale, ?string $ownOrder = null): array
    {
        return $this->sellable($items, $this->views(array_values(array_unique($items)), $locale), $ownOrder);
    }

    /**
     * Everything for sale of these products: the product itself, or each of its variants.
     *
     * @param list<string> $productIds
     *
     * @return array<string, SellableItem> by item id, in the order of the products
     */
    public function ofProducts(array $productIds, string $locale): array
    {
        $products = $this->views($productIds, $locale);
        $items = [];
        foreach ($products as $id => $product) {
            $itemIds = $product->identity->axes === [] ? [$id] : array_filter(array_map(static fn (ProductView $variant): ?string => $variant->identity->variantId, $product->shownVariants()));
            $items += array_fill_keys($itemIds, $id);
        }

        return $this->sellable($items, $products, null);
    }

    /**
     * @param list<string> $productIds
     *
     * @return array<string, ProductView> by product id
     */
    private function views(array $productIds, string $locale): array
    {
        $products = [];
        foreach ($this->products->ofIds($productIds) as $product) {
            $products[$product->getId()] = $this->views->build($product, null, $locale);
        }

        return $products;
    }

    /**
     * @param array<string, string>      $items    product id by item id
     * @param array<string, ProductView> $products by product id
     *
     * @return array<string, SellableItem>
     */
    private function sellable(array $items, array $products, ?string $ownOrder): array
    {
        $productIds = array_values(array_unique($items));
        $histories = $this->prices->histories($productIds);
        $left = $this->availability->leftOf(array_map(strval(...), array_keys($items)), $ownOrder);

        $sellable = [];
        foreach ($items as $itemId => $productId) {
            $product = $products[$productId] ?? null;
            $shown = $product === null ? null : self::shown($product, $itemId);
            $price = $histories[$productId]->of($itemId, $this->clock->now());
            if ($product !== null && $shown !== null && $price !== null) {
                $sellable[$itemId] = new SellableItem($itemId, $product, $shown, $price, $left[$itemId] ?? null);
            }
        }

        return $sellable;
    }

    private static function shown(ProductView $product, string $itemId): ?ProductView
    {
        if (! $product->isShown()) {
            return null;
        }
        if ($product->identity->axes === []) {
            return $product->id() === $itemId ? $product : null;
        }

        return array_find($product->shownVariants(), static fn (ProductView $variant): bool => $variant->identity->variantId === $itemId);
    }
}

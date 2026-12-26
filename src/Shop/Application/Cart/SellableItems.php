<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;
use Yiggle\Hive\Shop\Application\Price\Agreements;
use Yiggle\Hive\Shop\Application\Price\Prices;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;

/**
 * What is for sale now, nothing when the shop stopped selling: shown on the website in the language, at the visitor's price. Everything a cart shows or orders is
 * looked up here, never taken from the browser.
 *
 * @internal
 */
final readonly class SellableItems
{
    public function __construct(
        private ProductViewsInterface $products,
        private Prices $prices,
        private Agreements $agreements,
        private ShopAvailability $availability,
        private ClockInterface $clock,
        #[Autowire(param: 'yiggle_hive.shop.selling')]
        private bool $selling = true,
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
        return ! $this->selling ? [] : $this->sellable($items, $this->products->ofProducts(array_values(array_unique($items)), $locale), $ownOrder);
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
        $products = $this->selling ? $this->products->ofProducts($productIds, $locale) : [];
        $items = [];
        foreach ($products as $id => $product) {
            $itemIds = $product->identity->axes === [] ? [$id] : array_filter(array_map(static fn (ProductView $variant): ?string => $variant->identity->variantId, $product->shownVariants()));
            $items += array_fill_keys($itemIds, $id);
        }

        return $this->sellable($items, $products, null);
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
        $agreed = $this->agreements->forVisitor($productIds);
        $everybody = $this->agreements->forEverybody($productIds);
        $left = $this->availability->leftOf(array_map(strval(...), array_keys($items)), $ownOrder);

        $sellable = [];
        foreach ($items as $itemId => $productId) {
            $product = $products[$productId] ?? null;
            $shown = $product === null ? null : self::shown($product, $itemId);
            $price = $agreed->of($histories[$productId], $productId, $itemId, $this->clock->now());
            if ($product !== null && $shown !== null && $price !== null) {
                $sellable[$itemId] = new SellableItem($itemId, $product, $shown, $price->one, $left[$itemId] ?? null, new PriceContext($price->steps, $everybody->usual($histories[$productId], $productId, $itemId, $this->clock->now())));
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

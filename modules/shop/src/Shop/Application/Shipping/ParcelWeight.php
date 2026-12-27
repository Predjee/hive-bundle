<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;
use Yiggle\Hive\Shop\Application\Delivery\ItemWeight;

/**
 * What goods weigh, from the property of the product type that says so.
 *
 * @internal
 */
final readonly class ParcelWeight
{
    public function __construct(
        private ProductDirectoryInterface $directory,
        private ProductViewsInterface $products,
        private ItemWeight $weight,
    ) {
    }

    /**
     * @param list<string> $itemIds
     *
     * @return array<string, int> grams of one unit, by item
     */
    public function of(array $itemIds, string $locale): array
    {
        $productIds = array_filter(array_combine($itemIds, array_map($this->directory->productIdOf(...), $itemIds)));
        $products = $productIds === [] ? [] : $this->products->ofProducts(array_values(array_unique($productIds)), $locale);
        $grams = [];
        foreach ($productIds as $itemId => $productId) {
            $product = $products[$productId] ?? null;
            $item = $product === null ? null : array_find($product->items(), static fn (ProductView $one): bool => $one->itemId() === $itemId) ?? $product;
            $grams[$itemId] = $item === null ? 0 : $this->weight->gramsOf($item);
        }

        return $grams;
    }
}

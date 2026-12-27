<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Round;

use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;

/**
 * How products look, for somebody who has to find them.
 *
 * @internal
 */
final readonly class ProductCards
{
    public function __construct(
        private ProductDirectoryInterface $directory,
        private ProductViewsInterface $products,
        private CatalogImagesInterface $images,
    ) {
    }

    /**
     * @param list<string> $itemIds
     *
     * @return array<string, ProductCard> by item; one that is gone from the catalogue is left out
     */
    public function of(array $itemIds, string $locale): array
    {
        $productIds = array_filter(array_combine($itemIds, array_map($this->directory->productIdOf(...), $itemIds)));
        $products = $productIds === [] ? [] : $this->products->ofProducts(array_values(array_unique($productIds)), $locale);
        $cards = [];
        foreach ($productIds as $itemId => $productId) {
            $product = $products[$productId] ?? null;
            $item = $product === null ? null : array_find($product->items(), static fn (ProductView $one): bool => $one->itemId() === $itemId) ?? $product;
            if ($product !== null && $item !== null) {
                $cards[$itemId] = $this->card($product, $item, $locale);
            }
        }

        return $cards;
    }

    private function card(ProductView $product, ProductView $item, string $locale): ProductCard
    {
        $picture = $item->imageIds()[0] ?? $product->imageIds()[0] ?? null;

        return new ProductCard(
            $product->id(),
            implode(' · ', array_unique(array_filter([$product->name(), $item->isVariant() ? $item->variantLabel() : null]))),
            $item->sku(),
            $item->withRole(AttributeRole::Barcode)->text ?: null,
            $picture === null ? null : $this->images->picture($picture, $locale),
        );
    }
}

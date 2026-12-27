<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Infrastructure\Catalog;

use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Catalog\Application\Set\SetPartsInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Picking\Application\Items\Item;
use Yiggle\Hive\Picking\Application\Items\ItemsInterface;

/**
 * How the products of the catalogue look, and what is in a set.
 *
 * @internal
 */
final readonly class CatalogItems implements ItemsInterface
{
    public function __construct(
        private ProductDirectoryInterface $directory,
        private ProductViewsInterface $products,
        private CatalogImagesInterface $images,
        private SetPartsInterface $sets,
    ) {
    }

    #[\Override]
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

    #[\Override]
    public function partsOf(array $itemIds): array
    {
        return $itemIds === [] ? [] : $this->sets->of($itemIds);
    }

    #[\Override]
    public function gone(array $productIds): array
    {
        return $this->directory->goneForGood($productIds);
    }

    #[\Override]
    public function withNumbers(array $articleNumbers): array
    {
        return $this->directory->itemsWith($articleNumbers);
    }

    private function card(ProductView $product, ProductView $item, string $locale): Item
    {
        $picture = $item->imageIds()[0] ?? $product->imageIds()[0] ?? null;

        return new Item(
            $product->id(),
            implode(' · ', array_unique(array_filter([$product->name(), $item->isVariant() ? $item->variantLabel() : null]))),
            $item->sku(),
            $item->withRole(AttributeRole::Barcode)->text ?: null,
            $picture === null ? null : $this->images->picture($picture, $locale),
        );
    }
}

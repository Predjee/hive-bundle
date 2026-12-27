<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

use Yiggle\Hive\Catalog\Application\Product\ItemCard;
use Yiggle\Hive\Catalog\Application\Product\ItemCardsInterface;
use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Shared\Domain\Joined;

/**
 * @internal
 */
final readonly class ItemCards implements ItemCardsInterface
{
    public function __construct(
        private ProductDirectoryInterface $directory,
        private ProductViewsInterface $products,
        private CatalogImagesInterface $images,
        private ItemSearchInterface $search,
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
    public function find(string $text, string $locale, int $limit): array
    {
        $text = trim($text);
        if ($text === '') {
            return [];
        }
        $exact = $this->directory->itemsWith([$text])[$text] ?? null;

        return $exact !== null ? $this->search->itemsOf([$exact]) : ($this->search->withBarcode($text) ?: $this->search->named($text, $locale, $limit));
    }

    private function card(ProductView $product, ProductView $item, string $locale): ItemCard
    {
        $picture = $item->imageIds()[0] ?? $product->imageIds()[0] ?? null;

        return new ItemCard(
            $product->id(),
            Joined::with(' · ', array_unique([$product->name(), $item->isVariant() ? $item->variantLabel() : null])),
            $item->sku(),
            $item->withRole(AttributeRole::Barcode)->text ?: null,
            $picture === null ? null : $this->images->picture($picture, $locale),
        );
    }
}

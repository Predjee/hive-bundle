<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Stock;

use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * What an item id names: a product, or one of its variants.
 *
 * @internal
 */
final readonly class SellableItems
{
    public function __construct(
        private ProductRepositoryInterface $products,
    ) {
    }

    /**
     * @return array{Product, ?Variant}
     *
     * @throws CatalogItemNotFound
     */
    public function resolve(string $itemId): array
    {
        $product = $this->products->get($itemId);
        if ($product !== null) {
            return [$product, null];
        }
        $product = $this->products->ofVariant($itemId);
        $variant = $product === null ? null : array_find($product->getVariants(), static fn (Variant $variant): bool => $variant->getId() === $itemId);

        return $variant === null ? throw CatalogItemNotFound::of('sellable item', $itemId) : [$product, $variant];
    }
}

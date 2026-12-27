<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * @internal
 */
final readonly class ProductViewProvider implements ProductViewProviderInterface, ProductViewsInterface
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private ProductViewBuilder $builder,
    ) {
    }

    #[\Override]
    public function product(string $productId, string $locale): ?ProductView
    {
        $product = $this->products->get($productId);

        return $product === null ? null : $this->builder->build($product, null, $locale);
    }

    #[\Override]
    public function variant(string $productId, string $variantId, string $locale): ?ProductView
    {
        $product = $this->products->get($productId);
        $variant = array_find($product?->getVariants() ?? [], static fn (Variant $one): bool => $one->getId() === $variantId);

        return $product === null || $variant === null ? null : $this->builder->build($product, $variant, $locale);
    }

    #[\Override]
    public function ofProducts(array $productIds, string $locale): array
    {
        return $this->builder->buildAll([...$this->products->ofIds($productIds)], $locale);
    }
}

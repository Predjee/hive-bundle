<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

/**
 * One product as the website reads it; `ProductViewsInterface` gives many at once.
 *
 * @api
 */
interface ProductViewProviderInterface
{
    /**
     * The product with its variants, or null when there is no such product.
     */
    public function product(string $productId, string $locale): ?ProductView;

    public function variant(string $productId, string $variantId, string $locale): ?ProductView;
}

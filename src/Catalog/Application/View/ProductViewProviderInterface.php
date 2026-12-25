<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

/**
 * Products as the website and the shop read them. Replace it to add to a view what another system knows.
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

    /**
     * Many products at once, each with its variants, in the order of the ids; an id without a product is left out.
     *
     * @param list<string> $productIds
     *
     * @return array<string, ProductView> by product id
     */
    public function products(array $productIds, string $locale): array;
}

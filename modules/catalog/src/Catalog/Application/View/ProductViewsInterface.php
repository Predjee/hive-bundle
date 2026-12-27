<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

/**
 * Many products at once, for a list or a cart: a fixed number of queries, however many there are.
 *
 * @api
 *
 * @use-only
 */
interface ProductViewsInterface
{
    /**
     * Each with its variants, in the order of the ids; an id without a product is left out.
     *
     * @param list<string> $productIds
     *
     * @return array<string, ProductView> by product id
     */
    public function ofProducts(array $productIds, string $locale): array;
}

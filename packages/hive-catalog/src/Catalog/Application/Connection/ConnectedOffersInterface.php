<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Connection;

use Yiggle\Hive\Catalog\Application\View\ProductView;

/**
 * The offers of every connected shop together, each product from one of them.
 *
 * @api
 *
 * @use-only
 */
interface ConnectedOffersInterface
{
    /**
     * @param list<ProductView> $products
     *
     * @return array<string, non-empty-array<string, ConnectedOffer>> by product id and item id
     */
    public function of(array $products): array;

    /**
     * What a product costs in the shop that sells it, for filtering and sorting.
     *
     * @return list<int> in the smallest unit, of its items priced in this currency
     */
    public function pricesOf(string $productId, string $currency): array;
}

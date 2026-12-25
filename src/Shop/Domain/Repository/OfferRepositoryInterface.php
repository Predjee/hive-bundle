<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

/**
 * Everything the shop keeps on products, across prices and terms.
 *
 * @internal
 */
interface OfferRepositoryInterface
{
    /**
     * @return list<string> the products with a price or terms
     */
    public function productIds(): array;

    /**
     * @param list<string> $productIds
     */
    public function removeOf(array $productIds): void;
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Repository;

use Yiggle\Hive\Catalog\Domain\Model\Product;

/**
 * @internal
 */
interface ProductRepositoryInterface
{
    /**
     * With its variants and values.
     */
    public function get(string $id): ?Product;

    public function add(Product $product): void;

    public function remove(Product $product): void;

    /**
     * The id of the product or variant that holds the article number, if another one does.
     */
    public function skuOwner(string $sku): ?string;
}

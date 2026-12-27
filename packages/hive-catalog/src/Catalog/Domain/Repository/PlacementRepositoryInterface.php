<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Repository;

use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductPlacement;

/**
 * @internal
 */
interface PlacementRepositoryInterface
{
    /**
     * @return list<ProductPlacement>
     */
    public function ofProduct(Product $product): array;

    /**
     * @return list<ProductPlacement> in order
     */
    public function inCategory(Category $category): array;

    public function nextPosition(Category $category): int;

    public function add(ProductPlacement $placement): void;

    public function remove(ProductPlacement $placement): void;
}

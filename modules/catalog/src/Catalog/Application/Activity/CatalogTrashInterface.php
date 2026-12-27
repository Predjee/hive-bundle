<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Activity;

use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;

/**
 * Keeps a removed product or category, so an editor can restore it.
 *
 * @internal
 */
interface CatalogTrashInterface
{
    public function product(Product $product, string $title): void;

    public function category(Category $category): void;

    /**
     * @return list<string> the products that can still be restored
     */
    public function productIds(): array;
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;

/**
 * Keeps the website in step with a saved or removed product or category: its addresses and its cached pages.
 *
 * @internal
 */
interface WebsitePublicationInterface
{
    public function productChanged(Product $product): void;

    public function productRemoved(string $productId): void;

    /**
     * With the categories below it, as their addresses start with its own.
     */
    public function categoryChanged(Category $category): void;

    public function categoryRemoved(string $categoryId): void;
}

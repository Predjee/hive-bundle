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
    /**
     * Once per product and flush: a new product's address is only found again when it is stored.
     */
    public function productChanged(Product $product): void;

    /**
     * What a product costs or how much is left of it changed: its cached pages go, its addresses stay.
     */
    public function offerChanged(string $productId): void;

    public function productRemoved(string $productId): void;

    /**
     * With the categories below it, as their addresses start with its own.
     */
    public function categoryChanged(Category $category): void;

    public function categoryRemoved(string $categoryId): void;
}

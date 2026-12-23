<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Yiggle\Hive\Catalog\Application\View\ProductView;

/**
 * A category as its page shows it.
 *
 * @api
 */
final readonly class CategoryPage
{
    /**
     * @param list<ProductView>     $products the shown products, in the category's order
     * @param array<string, string> $children subcategory id => name
     */
    public function __construct(
        public string $id,
        public string $name,
        public array $products,
        public array $children = [],
    ) {
    }
}

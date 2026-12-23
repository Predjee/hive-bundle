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
     * @param list<ProductView>     $products the shown products: in the category's order, or as filtered
     * @param array<string, string> $children subcategory id => name
     * @param list<CatalogFilter>   $filters  the filter block, with a search index
     */
    public function __construct(
        public string $id,
        public string $name,
        public array $products,
        public array $children = [],
        public array $filters = [],
        public int $total = 0,
    ) {
    }
}

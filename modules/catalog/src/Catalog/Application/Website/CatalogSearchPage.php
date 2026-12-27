<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Yiggle\Hive\Catalog\Application\View\ProductView;

/**
 * The website's product search: what a visitor typed, the shown products it found, and the filter block.
 *
 * @api
 */
final readonly class CatalogSearchPage
{
    /**
     * @param list<ProductView>   $products
     * @param list<CatalogFilter> $filters
     */
    public function __construct(
        public string $text,
        public array $products,
        public int $total,
        public array $filters,
        public bool $available,
    ) {
    }
}

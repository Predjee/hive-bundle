<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Search;

/**
 * @api
 */
final readonly class CatalogResult
{
    /**
     * @param list<string>                      $productIds in the asked order
     * @param array<string, array<string, int>> $facets       property code => choice code => number of products
     * @param array<string, int>                $productTypes product type id => number of products found of that type
     * @param array<string, array{min: int, max: int}> $spans property code => lowest and highest value among the products found
     */
    public function __construct(
        public array $productIds,
        public int $total,
        public array $facets = [],
        public array $productTypes = [],
        public array $spans = [],
    ) {
    }

    public static function none(): self
    {
        return new self([], 0);
    }
}

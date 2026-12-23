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
     * @param array<string, array<string, int>> $facets     property code => choice code => number of products
     */
    public function __construct(
        public array $productIds,
        public int $total,
        public array $facets = [],
    ) {
    }

    public static function none(): self
    {
        return new self([], 0);
    }
}

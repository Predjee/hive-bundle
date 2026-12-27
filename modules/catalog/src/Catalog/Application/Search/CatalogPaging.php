<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Search;

/**
 * @api
 */
final readonly class CatalogPaging
{
    public function __construct(
        public int $limit = 20,
        public int $offset = 0,
    ) {
    }
}

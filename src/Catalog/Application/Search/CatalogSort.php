<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Search;

/**
 * @api
 */
final readonly class CatalogSort
{
    public const string NAME = 'name';

    /**
     * @param string $by `name`, or the code of a filterable number property, sorted on its lowest value
     */
    public function __construct(
        public string $by = self::NAME,
        public bool $descending = false,
    ) {
    }
}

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
     * What fits the text best first; by name without a text.
     */
    public const string BEST_MATCH = 'best';

    /**
     * @param string $by `name`, `best`, the code of a filterable number property or the key of a CatalogNumberInterface, sorted on its lowest value
     */
    public function __construct(
        public string $by = self::NAME,
        public bool $descending = false,
    ) {
    }
}

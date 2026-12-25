<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Search;

/**
 * Choices are filtered by their codes, ranges by stored values: whole numbers, decimals at their scale, measurements
 * in their base unit.
 *
 * @api
 */
final readonly class CatalogFilterSelection
{
    /**
     * @param array<string, list<string>>                $choices   property code => choice codes (`1`/`0` for yes or no); any of them matches
     * @param array<string, array{min: ?int, max: ?int}> $ranges    property code => bounds
     * @param list<string>                               $facets    property codes whose values are counted
     * @param bool                                       $shownOnly only what the website shows; the admin searches all
     * @param bool                                       $availableOnly only what can be ordered
     * @param list<string>                               $spans     number property codes whose lowest and highest value are wanted
     */
    public function __construct(
        public array $choices = [],
        public array $ranges = [],
        public array $facets = [],
        public bool $shownOnly = true,
        public bool $availableOnly = false,
        public array $spans = [],
    ) {
    }
}

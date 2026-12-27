<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Search;

use Yiggle\Hive\Catalog\Application\Fit\Subject;

/**
 * Choices are filtered by their codes, ranges by stored values: whole numbers, decimals at their scale, measurements
 * in their base unit.
 *
 * @api
 */
final class CatalogFilterSelection
{
    /**
     * What the products have to fit, by the code of the property that says so.
     *
     * @var array<string, Subject>
     */
    public private(set) array $fits = [];

    /**
     * @param array<string, list<string>>                $choices   property code => choice codes (`1`/`0` for yes or no); any of them matches
     * @param array<string, array{min: ?int, max: ?int}> $ranges    property code => bounds
     * @param list<string>                               $facets    property codes whose values are counted
     * @param bool                                       $shownOnly only what the website shows; the admin searches all
     * @param bool                                       $availableOnly only what can be ordered
     * @param list<string>                               $spans     number property codes whose lowest and highest value are wanted
     */
    public function __construct(
        public readonly array $choices = [],
        public readonly array $ranges = [],
        public readonly array $facets = [],
        public readonly bool $shownOnly = true,
        public readonly bool $availableOnly = false,
        public readonly array $spans = [],
    ) {
    }

    /**
     * @param array<string, Subject> $fits by the code of the property that says what a product fits
     */
    public function thatFit(array $fits): self
    {
        $selection = clone $this;
        $selection->fits = $fits;

        return $selection;
    }
}

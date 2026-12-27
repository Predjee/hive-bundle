<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

/**
 * One filter of a product list: a property visitors filter on, with its choices and how many products each has, or
 * a number's range.
 *
 * @api
 */
final readonly class CatalogFilter
{
    public const string CHOICE = 'choice';

    public const string RANGE = 'range';

    /**
     * One checkbox, `available`, to leave out what is sold out.
     */
    public const string AVAILABLE = 'available';

    /**
     * The order of the list: one choice, sent as `sort`. Only there when another slice adds a number to sort on.
     */
    public const string SORT = 'sort';

    /**
     * What the products have to fit, sent as `fit[<code>]`: labelled with what a visitor has, such as *Car*, with the one
     * chosen as its only choice.
     */
    public const string FIT = 'fit';

    /**
     * @param array<string, array{label: string, count: int, selected: bool}> $choices by choice code
     */
    public function __construct(
        public string $code,
        public string $label,
        public string $kind,
        public array $choices = [],
        public ?CatalogRange $range = null,
    ) {
    }
}

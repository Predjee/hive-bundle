<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

/**
 * One filter of a product list: a property visitors filter on, with its choices and how many products each has, or
 * the bounds a visitor entered for a number.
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
     * @param array<string, array{label: string, count: int, selected: bool}> $choices by choice code
     */
    public function __construct(
        public string $code,
        public string $label,
        public string $kind,
        public array $choices = [],
        public ?string $min = null,
        public ?string $max = null,
    ) {
    }
}

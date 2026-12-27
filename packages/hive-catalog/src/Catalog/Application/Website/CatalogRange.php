<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

/**
 * The bounds a visitor entered for a number, the lowest and highest value among the products found, and whether the
 * editor shows it as boxes or a slider (a `FilterDisplay` value). `step` is the smallest step the boxes take, such as
 * `0.01`.
 *
 * @api
 */
final readonly class CatalogRange
{
    public function __construct(
        public ?string $min = null,
        public ?string $max = null,
        public ?string $lowest = null,
        public ?string $highest = null,
        public string $display = 'boxes',
        public string $step = '1',
    ) {
    }
}

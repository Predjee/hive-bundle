<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

/**
 * The bounds a visitor entered for a number, and the lowest and highest value among the products found.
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
    ) {
    }
}

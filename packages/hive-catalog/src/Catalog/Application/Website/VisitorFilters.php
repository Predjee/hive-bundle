<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

/**
 * What a visitor chose in a product list's filter block, as the page's query string sends it: `filter`, `range`,
 * `available`, `sort` and `fit`. Unchecked input; CatalogFilters keeps only what the catalogue knows.
 *
 * @internal
 */
final readonly class VisitorFilters
{
    /**
     * @param array<array-key, mixed> $choices
     * @param array<array-key, mixed> $ranges
     * @param array<array-key, mixed> $fits
     */
    public function __construct(
        public array $choices = [],
        public array $ranges = [],
        public bool $availableOnly = false,
        public string $sort = '',
        public array $fits = [],
    ) {
    }

    /**
     * @param array<array-key, mixed> $query
     */
    public static function fromQuery(array $query): self
    {
        return new self(
            \is_array($query['filter'] ?? null) ? $query['filter'] : [],
            \is_array($query['range'] ?? null) ? $query['range'] : [],
            filter_var($query['available'] ?? false, \FILTER_VALIDATE_BOOL),
            \is_string($query['sort'] ?? null) ? $query['sort'] : '',
            \is_array($query['fit'] ?? null) ? $query['fit'] : [],
        );
    }
}

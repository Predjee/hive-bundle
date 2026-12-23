<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Yiggle\Hive\Catalog\Application\Search\CatalogSearchInterface;

/**
 * @internal
 */
final readonly class CatalogSearchPages
{
    private const int MAX_TEXT = 200;

    public function __construct(
        private CatalogSearchInterface $search,
        private CatalogFilters $filters,
        private CategoryPages $categories,
    ) {
    }

    /**
     * @param array<array-key, mixed> $choices
     * @param array<array-key, mixed> $ranges
     */
    public function page(string $text, string $locale, array $choices = [], array $ranges = [], int $page = 1): CatalogSearchPage
    {
        if (! $this->search->available()) {
            return new CatalogSearchPage($text, [], 0, [], false);
        }
        $query = $this->filters->query($locale, mb_substr($text, 0, self::MAX_TEXT), null, $choices, $ranges, CategoryPages::PAGE_SIZE, (CategoryPages::reachable($page) - 1) * CategoryPages::PAGE_SIZE);
        $result = $this->search->search($query);

        return new CatalogSearchPage($text, $this->categories->shown($result->productIds, $locale), $result->total, $this->filters->block($query, $result), true);
    }
}

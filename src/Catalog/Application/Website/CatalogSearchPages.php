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
        private ListPages $pages,
    ) {
    }

    public function page(string $text, string $locale, VisitorFilters $filters = new VisitorFilters(), int $page = 1): CatalogSearchPage
    {
        if (! $this->search->available()) {
            return new CatalogSearchPage($text, [], 0, [], false);
        }
        $query = $this->filters->query($locale, $text === '' ? null : mb_substr($text, 0, self::MAX_TEXT), null, $filters, $this->pages->paging($page));
        $result = $this->search->search($query);

        return new CatalogSearchPage($text, $this->categories->shown($result->productIds, $locale), $result->total, $this->filters->block($query, $result), true);
    }
}

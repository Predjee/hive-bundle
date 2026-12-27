<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Search;

/**
 * What a visitor or editor looks for in a locale: a text, a category, filters, an order and a page.
 *
 * @api
 */
final readonly class CatalogQuery
{
    public CatalogFilterSelection $filters;

    public CatalogSort $sort;

    public CatalogPaging $paging;

    /**
     * @param CatalogSort|null $sort null for the best match first, or by name when nothing is searched for
     */
    public function __construct(
        public string $locale,
        public ?string $text = null,
        public ?string $categoryId = null,
        ?CatalogFilterSelection $filters = null,
        ?CatalogSort $sort = null,
        ?CatalogPaging $paging = null,
    ) {
        $this->filters = $filters ?? new CatalogFilterSelection();
        $this->sort = $sort ?? new CatalogSort($text === null ? CatalogSort::NAME : CatalogSort::BEST_MATCH);
        $this->paging = $paging ?? new CatalogPaging();
    }
}

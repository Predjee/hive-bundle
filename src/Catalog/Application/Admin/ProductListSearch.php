<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Application\Search\CatalogFilterSelection;
use Yiggle\Hive\Catalog\Application\Search\CatalogPaging;
use Yiggle\Hive\Catalog\Application\Search\CatalogQuery;
use Yiggle\Hive\Catalog\Application\Search\CatalogSearchInterface;

/**
 * The admin product list: a search goes through the index, which finds texts of every property in the list's
 * language; without an index it matches names and article numbers in the database.
 *
 * @internal
 */
final readonly class ProductListSearch
{
    private const int MAX_FOUND = 500;

    public function __construct(
        private ProductListQueryInterface $list,
        private CatalogSearchInterface $search,
    ) {
    }

    /**
     * @return array{items: list<array{id: string, name: ?string, productType: string, sku: ?string, enabled: bool, variants: int, filled: int, required: int, complete: bool, incompleteIn: list<string>, imageId: ?int}>, total: int}
     */
    public function page(string $locale, int $page, int $limit, ?string $search, ProductListFilter $filter): array
    {
        if ($search === null || ! $this->search->available()) {
            return $this->list->page($locale, $page, $limit, $search, $filter);
        }
        $found = $this->search->search(new CatalogQuery($locale, $search, filters: new CatalogFilterSelection(shownOnly: false), paging: new CatalogPaging(self::MAX_FOUND)));

        return $this->list->page($locale, $page, $limit, $search, $filter, $found->productIds);
    }

    /**
     * @return list<string>
     */
    public function ids(string $locale, ?string $search, ProductListFilter $filter): array
    {
        if ($search === null || ! $this->search->available()) {
            return $this->list->ids($locale, $search, $filter);
        }
        $found = $this->search->search(new CatalogQuery($locale, $search, filters: new CatalogFilterSelection(shownOnly: false), paging: new CatalogPaging(self::MAX_FOUND)));

        return $this->list->ids($locale, $search, $filter, $found->productIds);
    }
}

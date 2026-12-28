<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Application\Search\CatalogFilterSelection;
use Yiggle\Hive\Catalog\Application\Search\CatalogPaging;
use Yiggle\Hive\Catalog\Application\Search\CatalogQuery;
use Yiggle\Hive\Catalog\Application\Search\CatalogSearchInterface;
use Yiggle\Hive\Catalog\Application\Stock\Availability;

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
        private Availability $availability,
    ) {
    }

    /**
     * @return array{items: list<array{id: string, name: ?string, productType: string, sku: ?string, enabled: bool, variants: int, filled: int, required: int, complete: bool, hasDraft: bool, missing: list<string>, incompleteIn: list<string>, imageId: ?int, onHand: ?int, stock: ?string}>, total: int}
     */
    public function page(string $locale, int $page, int $limit, ?string $search, ProductListFilter $filter): array
    {
        return $this->list->page($locale, $page, $limit, $search, $filter, $this->found($locale, $search));
    }

    /**
     * How many products each view holds within the search and the filter; the index is searched once.
     *
     * @return array<string, int> by view
     */
    public function counts(string $locale, ?string $search, ProductListFilter $filter): array
    {
        $found = $this->found($locale, $search);
        $counts = [];
        foreach (ProductListView::cases() as $view) {
            $counts[$view->value] = $this->list->count($locale, $search, $view->narrow($filter), $found);
        }

        return $counts;
    }

    /**
     * @return list<string>
     */
    public function ids(string $locale, ?string $search, ProductListFilter $filter): array
    {
        return $this->list->ids($locale, $search, $filter, $this->found($locale, $search));
    }

    /**
     * The products a selection field holds, in its order; one that no longer exists is left out.
     *
     * @param list<string> $ids
     *
     * @return array{items: list<array{id: string, name: ?string, productType: string, sku: ?string, enabled: bool, variants: int, filled: int, required: int, complete: bool, hasDraft: bool, missing: list<string>, incompleteIn: list<string>, imageId: ?int, onHand: ?int, stock: ?string}>, total: int}
     */
    public function chosen(string $locale, array $ids): array
    {
        $rows = array_column($this->list->page($locale, 1, max(1, \count($ids)), null, new ProductListFilter(), $ids)['items'], null, 'id');
        $items = array_values(array_filter(array_map(static fn (string $id): ?array => $rows[$id] ?? null, $ids)));

        return [
            'items' => $items,
            'total' => \count($items),
        ];
    }

    /**
     * Which of these products are sold on, although none is left.
     *
     * @param list<array{id: string, stock: ?string, ...}> $items
     *
     * @return list<string>
     */
    public function comeLater(array $items): array
    {
        return $this->availability->sellOnOrder(array_column(array_filter($items, static fn (array $row): bool => $row['stock'] === StockStanding::SoldOut->value), 'id'));
    }

    /**
     * The products the index finds for the search, or null to search the database (no search, or no index).
     *
     * @return list<string>|null
     */
    private function found(string $locale, ?string $search): ?array
    {
        if ($search === null || ! $this->search->available()) {
            return null;
        }

        return $this->search->search(new CatalogQuery($locale, $search, filters: new CatalogFilterSelection(shownOnly: false), paging: new CatalogPaging(self::MAX_FOUND)))->productIds;
    }
}

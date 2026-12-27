<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

/**
 * @internal
 */
interface ProductListQueryInterface
{
    /**
     * Products by name in the locale (in another language when it has none there), newest first; each row with its id, name, product type id, article number,
     * active flag, number of variants, completeness in the locale, the locales it is not complete in and its picture. `$ids` keeps only those; with a search they are what an index found for it.
     *
     * @param list<string>|null $ids
     *
     * @return array{items: list<array{id: string, name: ?string, productType: string, sku: ?string, enabled: bool, variants: int, filled: int, required: int, complete: bool, hasDraft: bool, missing: list<string>, incompleteIn: list<string>, imageId: ?int, onHand: ?int, stock: ?string, lowLeft: ?int}>, total: int}
     */
    public function page(string $locale, int $page, int $limit, ?string $search, ProductListFilter $filter, ?array $ids = null): array;

    /**
     * How many products the page would list over all its pages.
     *
     * @param list<string>|null $ids
     */
    public function count(string $locale, ?string $search, ProductListFilter $filter, ?array $ids = null): int;

    /**
     * Every product the page would list over all its pages, newest first.
     *
     * @param list<string>|null $ids
     *
     * @return list<string>
     */
    public function ids(string $locale, ?string $search, ProductListFilter $filter, ?array $ids = null): array;
}

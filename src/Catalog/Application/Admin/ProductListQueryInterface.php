<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

/**
 * @internal
 */
interface ProductListQueryInterface
{
    /**
     * Products by name in the locale, newest first; each row with its id, name, product type id, article number,
     * active flag, number of variants and completeness in the locale. `$complete` keeps only complete (true) or
     * incomplete (false) products; `$ids` keeps only those, as a search found them.
     *
     * @param list<string>|null $ids
     *
     * @return array{items: list<array{id: string, name: ?string, productType: string, sku: ?string, enabled: bool, variants: int, filled: int, required: int, complete: bool}>, total: int}
     */
    public function page(string $locale, int $page, int $limit, ?string $search, ?bool $complete = null, ?array $ids = null): array;
}

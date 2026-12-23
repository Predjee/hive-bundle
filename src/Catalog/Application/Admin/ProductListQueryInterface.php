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
     * active flag and number of variants.
     *
     * @return array{items: list<array{id: string, name: ?string, productType: string, sku: ?string, enabled: bool, variants: int}>, total: int}
     */
    public function page(string $locale, int $page, int $limit, ?string $search): array;
}

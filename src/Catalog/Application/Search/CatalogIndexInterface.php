<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Search;

/**
 * Brings the search index in line with the products as they are saved: a product shown in a locale is (re)written,
 * one that is not, or no longer exists, is taken out.
 *
 * @internal
 */
interface CatalogIndexInterface
{
    /**
     * @param list<string> $productIds
     */
    public function index(array $productIds): void;
}

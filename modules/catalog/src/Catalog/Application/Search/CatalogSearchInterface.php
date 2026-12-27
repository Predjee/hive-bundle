<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Search;

/**
 * Finds products through the search index. Without a configured SEAL engine nothing is found and `available()` says
 * so, so a list can fall back to the database.
 *
 * @api
 */
interface CatalogSearchInterface
{
    public function search(CatalogQuery $query): CatalogResult;

    public function available(): bool;
}

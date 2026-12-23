<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

/**
 * Tells which referenced items do not exist, so a value never points to nothing.
 *
 * @internal
 */
interface CatalogReferencesInterface
{
    /**
     * @param list<string> $ids
     *
     * @return list<string> the ids of the kind that do not exist
     */
    public function missing(string $kind, array $ids): array;
}

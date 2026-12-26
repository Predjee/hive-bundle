<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

/**
 * @internal
 */
interface CatalogUrlsInterface
{
    /**
     * The page of a product or category in the locale, or null when it has none.
     */
    public function url(string $resourceKey, string $id, string $locale): ?string;

    /**
     * Looks up many at once before a list asks for each.
     *
     * @param list<string> $ids
     */
    public function prepare(string $resourceKey, array $ids, string $locale): void;
}

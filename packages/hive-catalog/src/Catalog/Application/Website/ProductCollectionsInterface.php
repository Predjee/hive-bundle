<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

/**
 * The collections an editor can choose from, and the products the website shows of one.
 *
 * @api
 *
 * @use-only
 */
interface ProductCollectionsInterface
{
    /**
     * @return list<ProductCollection> categories first, by name
     */
    public function all(string $locale): array;

    /**
     * @return list<string> ids of the products shown in the language; none for a key that is gone
     */
    public function productIds(string $key, string $locale, int $limit): array;

    /**
     * @param list<string> $productIds
     *
     * @return list<string> the keys of every collection that holds at least one of them
     */
    public function containing(array $productIds): array;

    /**
     * @param list<string> $productIds
     *
     * @return array<string, list<string>> the keys of the collections each product is in, also those above its own; by product
     */
    public function ofEach(array $productIds): array;
}

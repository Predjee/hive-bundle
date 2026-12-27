<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

/**
 * Products the website may show in a locale (active and complete there), for lists such as smart content.
 *
 * @internal
 */
interface ShownProductsQueryInterface
{
    /**
     * In a category: in its order, below it too with `$withSubcategories`; otherwise by name.
     *
     * @param list<string> $productTypeIds none means any
     *
     * @return list<array{id: string, name: string}>
     */
    public function find(string $locale, ?string $categoryId, bool $withSubcategories, array $productTypeIds, ?int $limit, int $offset): array;

    /**
     * @param list<string> $productTypeIds
     */
    public function count(string $locale, ?string $categoryId, bool $withSubcategories, array $productTypeIds): int;

    /**
     * @param non-empty-list<string> $productIds
     *
     * @return list<array{product: string, type: string, path: string}> the product type and the path of each category they are in, empty
     *                                                 for a product in none
     */
    public function places(array $productIds): array;
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Repository;

/**
 * @internal
 */
interface ItemFeedRepositoryInterface
{
    public function sourceOf(string $itemId, string $field): ?string;

    /**
     * @return array<string, string> source by field, of what a system keeps for the product or any of its variants
     */
    public function ofProduct(string $productId): array;

    /**
     * From now on the source keeps the field of these items.
     *
     * @param array<string, string> $items product id by item id
     */
    public function keep(array $items, string $field, string $source): void;

    public function release(string $source, string $field): int;
}

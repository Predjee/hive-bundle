<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Domain\Repository;

/**
 * @internal
 */
interface ShelfPlaceRepositoryInterface
{
    /**
     * @param list<string> $itemIds
     *
     * @return array<string, string> by item; one without a place is left out
     */
    public function of(array $itemIds): array;

    /**
     * @param string $place empty to forget it
     */
    public function put(string $productId, string $itemId, string $place): void;

    /**
     * @return list<string>
     */
    public function productIds(): array;

    /**
     * @param list<string> $productIds
     */
    public function removeOf(array $productIds): void;
}

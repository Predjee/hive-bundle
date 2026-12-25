<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Repository;

use Yiggle\Hive\Catalog\Domain\Model\Stock;

/**
 * @internal
 */
interface StockRepositoryInterface
{
    public function get(string $itemId): ?Stock;

    /**
     * As stored now, also after units were added or taken in this request.
     */
    public function onHand(string $itemId): ?int;

    /**
     * @return array<string, int> on hand by item id
     */
    public function ofProduct(string $productId): array;

    /**
     * @param list<string> $itemIds
     *
     * @return array<string, int> on hand by item id, for the items that are counted
     */
    public function onHandOf(array $itemIds): array;

    /**
     * @param list<string> $itemIds
     *
     * @return array<string, int> by item id, at how many left it runs low, for the items whose product type says so
     */
    public function lowLevelsOf(array $itemIds): array;

    /**
     * Whether any item is counted, so lists only offer to leave out what is sold out when there can be any.
     */
    public function anyCounted(): bool;

    public function add(Stock $stock): void;

    public function remove(Stock $stock): void;

    /**
     * In a transaction that keeps the item's row to itself; the operation gets the count as stored at that moment.
     *
     * @template T
     *
     * @param callable(?int): T $operation
     *
     * @return T
     */
    public function exclusively(string $itemId, callable $operation): mixed;

    /**
     * Adds or takes units in one statement, so parallel changes never lose one or go below zero. Null when the item's
     * stock is not counted.
     *
     * @return array{productId: string, previous: int, onHand: int}|null
     *
     * @throws \Yiggle\Hive\Catalog\Domain\Model\NotEnoughStock
     */
    public function adjust(string $itemId, int $delta): ?array;
}

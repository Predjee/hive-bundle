<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Stock;

use Yiggle\Hive\Catalog\Domain\Model\NotEnoughStock;

/**
 * The stock of sellable items: a product without variants, or a variant, by id. Replace it to read stock from another
 * system; the catalogue's screens, its website and the shop all go through it.
 *
 * @api
 */
interface StockInterface
{
    /**
     * Null when the item's stock is not counted: it is always available.
     */
    public function onHand(string $itemId): ?int;

    /**
     * The counts of several items at once, for a list; an item that is not counted is left out.
     *
     * @param list<string> $itemIds
     *
     * @return array<string, int> by item id
     */
    public function onHandOf(array $itemIds): array;

    /**
     * Takes sold units in one step, so two buyers never get the last one; an item whose stock is not counted is left
     * as it is.
     *
     * @throws NotEnoughStock
     */
    public function take(string $itemId, int $quantity): void;

    /**
     * Puts units back that can be sold again, such as returned ones; an item whose stock is not counted is left as it
     * is.
     */
    public function putBack(string $itemId, int $quantity): void;

    /**
     * Runs an operation while no other request changes or counts on this item's stock, and tells it how many units are
     * on hand at that moment; null when its stock is not counted. What the operation takes or puts back is kept only
     * when it succeeds.
     *
     * @template T
     *
     * @param callable(?int): T $operation
     *
     * @return T
     */
    public function exclusively(string $itemId, callable $operation): mixed;
}

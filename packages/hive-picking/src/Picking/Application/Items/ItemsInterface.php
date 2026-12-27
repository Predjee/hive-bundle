<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Items;

/**
 * What there is to know about products, for whoever has to find them. The catalogue knows it; without one, an order says itself
 * what to look for.
 *
 * @api
 */
interface ItemsInterface
{
    /**
     * @param list<string> $itemIds
     *
     * @return array<string, Item> by item; one that is gone is left out
     */
    public function of(array $itemIds, string $locale): array;

    /**
     * @param list<string> $itemIds
     *
     * @return array<string, array<string, int>> the units of each part, by set
     */
    public function partsOf(array $itemIds): array;

    /**
     * @param list<string> $productIds
     *
     * @return list<string> those that no longer exist
     */
    public function gone(array $productIds): array;

    /**
     * @param list<string> $articleNumbers of orders from elsewhere
     *
     * @return array<string, string> item id by article number
     */
    public function withNumbers(array $articleNumbers): array;
}

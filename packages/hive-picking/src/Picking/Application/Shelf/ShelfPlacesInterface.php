<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Shelf;

/**
 * Where products lie. Picking keeps a place per product itself; a warehouse that keeps more replaces this service, and the field
 * on the product goes.
 *
 * @api
 */
interface ShelfPlacesInterface
{
    /**
     * @param list<string> $itemIds
     *
     * @return array<string, string> by item, where to take it from; one without a place is left out
     */
    public function of(array $itemIds): array;
}

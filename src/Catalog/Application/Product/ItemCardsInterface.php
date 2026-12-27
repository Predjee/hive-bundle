<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

/**
 * For the screens of people who have goods in their hands.
 *
 * @api
 * @use-only
 */
interface ItemCardsInterface
{
    /**
     * @param list<string> $itemIds
     *
     * @return array<string, ItemCard> by item; one that is gone from the catalogue is left out
     */
    public function of(array $itemIds, string $locale): array;

    /**
     * An article number or barcode finds the one it is of. Anything else finds products by a part of their name or number, each
     * variant apart.
     *
     * @return list<string> item ids
     */
    public function find(string $text, string $locale, int $limit): array;
}

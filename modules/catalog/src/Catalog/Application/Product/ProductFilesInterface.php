<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

/**
 * The files somebody buys, by the property with the role Download.
 *
 * @api
 *
 * @use-only
 */
interface ProductFilesInterface
{
    /**
     * @param array<string, string> $productOf product id by item id
     *
     * @return array<string, list<int>> media ids by item id: a variant's own, else its product's; an item without files is left out
     */
    public function of(array $productOf, string $locale): array;

    /**
     * Whether a file of the media library is sold, so it is only for who paid.
     */
    public function isSold(int $mediaId): bool;
}

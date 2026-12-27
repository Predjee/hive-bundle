<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

/**
 * @internal
 */
interface ItemSearchInterface
{
    /**
     * @param list<string> $ids products, or variants
     *
     * @return list<string> a product with variants is not on a shelf itself, so its variants instead
     */
    public function itemsOf(array $ids): array;

    /**
     * @return list<string> the variant that has it, or every item of the product that does
     */
    public function withBarcode(string $barcode): array;

    /**
     * @return list<string> the items of products with this in their name or a number
     */
    public function named(string $text, string $locale, int $limit): array;
}

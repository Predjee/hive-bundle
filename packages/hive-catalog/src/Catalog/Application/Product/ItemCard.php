<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

/**
 * A product or variant in a few words, for somebody who has to recognize it.
 *
 * @api
 */
final readonly class ItemCard
{
    /**
     * @param string $productId the product it is a variant of, or its own id
     */
    public function __construct(
        public string $productId,
        public string $label,
        public ?string $articleNumber,
        public ?string $barcode,
        public ?string $picture,
    ) {
    }
}

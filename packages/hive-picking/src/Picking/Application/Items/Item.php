<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Items;

/**
 * @api
 */
final readonly class Item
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

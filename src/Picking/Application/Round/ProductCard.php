<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Round;

/**
 * @internal
 */
final readonly class ProductCard
{
    public function __construct(
        public string $productId,
        public string $label,
        public ?string $articleNumber,
        public ?string $barcode,
        public ?string $picture,
    ) {
    }
}

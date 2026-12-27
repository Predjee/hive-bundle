<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

/**
 * Which product or variant a view shows.
 *
 * @api
 */
final readonly class ProductIdentity
{
    /**
     * @param list<string> $axes the codes of the properties variants differ in, in axis order
     */
    public function __construct(
        public string $productId,
        public ?string $variantId,
        public string $productType,
        public ?string $sku,
        public bool $enabled,
        public array $axes = [],
    ) {
    }
}

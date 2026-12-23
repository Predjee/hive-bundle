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
    public function __construct(
        public string $productId,
        public ?string $variantId,
        public string $productType,
        public ?string $sku,
        public bool $enabled,
    ) {
    }
}

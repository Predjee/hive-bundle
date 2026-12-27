<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

/**
 * The handler returns the new product.
 *
 * @internal
 */
final readonly class CopyProductMessage
{
    public function __construct(
        public string $productId,
        public string $sku,
        public bool $withVariants,
        public string $locale,
    ) {
    }
}

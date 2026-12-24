<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

use Yiggle\Hive\Catalog\Application\Product\ProductChange;

/**
 * The handler returns the product.
 *
 * @internal
 */
final readonly class CreateProductMessage
{
    public function __construct(
        public string $productTypeId,
        public ProductChange $change,
    ) {
    }
}

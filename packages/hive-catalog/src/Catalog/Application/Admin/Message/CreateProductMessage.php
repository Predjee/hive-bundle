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
    /**
     * @param array<string, mixed> $form the product form as sent, for the tabs other contexts add
     */
    public function __construct(
        public string $productTypeId,
        public ProductChange $change,
        public array $form = [],
    ) {
    }
}

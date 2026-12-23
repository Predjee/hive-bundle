<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product\Message;

/**
 * The required properties of a product type changed: its products' completeness is counted again.
 *
 * @internal
 */
final readonly class RefreshCompleteness
{
    public function __construct(
        public string $productTypeId,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

/**
 * The handler returns the product.
 *
 * @internal
 */
final readonly class GenerateVariantsMessage
{
    /**
     * @param array<string, list<string>> $axisValues axis property code => choice codes
     */
    public function __construct(
        public string $productId,
        public array $axisValues,
        public string $skuPattern,
    ) {
    }
}

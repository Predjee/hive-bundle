<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

/**
 * The handler returns the new product.
 *
 * @internal
 */
final readonly class CreateProductMessage
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        public string $productTypeId,
        public array $data,
        public string $locale,
    ) {
    }
}

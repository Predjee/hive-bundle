<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

/**
 * A copy of a product under a new article number, with or without its variants.
 *
 * @internal
 */
final readonly class CopyProductInput
{
    public function __construct(
        public string $sku = '',
        public bool $withVariants = true,
    ) {
    }
}

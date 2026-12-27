<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

use Yiggle\Hive\Catalog\Domain\Model\AttributeMode;

/**
 * One property of a product type: whether each variant has its own value, and whether it must be filled in.
 *
 * @internal
 */
final readonly class ProductTypeAttributeInput
{
    public function __construct(
        public ?string $attribute = null,
        public AttributeMode $mode = AttributeMode::Shared,
        public bool $required = false,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeValue;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;

/**
 * A property's value as a product or variant has it, and whether it comes from the product.
 *
 * @internal
 */
final readonly class ResolvedValue
{
    public function __construct(
        public Attribute $attribute,
        public AttributeValue $value,
        public bool $inherited,
    ) {
    }
}

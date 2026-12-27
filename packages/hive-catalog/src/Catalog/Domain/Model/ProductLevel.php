<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * What holds a value: a product of a type without variant axes, a product with variants, or one of its variants.
 *
 * @api
 */
enum ProductLevel: string
{
    case Product = 'product';

    case ProductWithVariants = 'product_with_variants';

    case Variant = 'variant';
}

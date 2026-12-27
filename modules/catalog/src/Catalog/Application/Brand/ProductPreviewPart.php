<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Brand;

use Yiggle\Hive\Shared\Application\Brand\BrandPreviewPartInterface;

/**
 * A product with its price and button.
 *
 * @internal
 */
final readonly class ProductPreviewPart implements BrandPreviewPartInterface
{
    #[\Override]
    public function part(): string
    {
        return 'shop';
    }
}

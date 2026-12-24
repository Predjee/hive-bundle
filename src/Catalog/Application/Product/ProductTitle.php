<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Product;

/**
 * What a product is called where it is listed by name: its name in the site's first language unless another is given,
 * else its article number, else its id.
 *
 * @internal
 */
final readonly class ProductTitle
{
    public function __construct(
        private ProductValues $values,
        private ContentLocalesInterface $locales,
    ) {
    }

    public function of(Product $product, ?string $locale = null): string
    {
        $name = $this->values->normalised($product, null, $locale ?? $this->locales->all()[0])[Attribute::NAME] ?? null;

        return \is_string($name) && $name !== '' ? $name : ($product->getSku() ?? $product->getId());
    }
}

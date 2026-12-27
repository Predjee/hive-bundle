<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Yiggle\Hive\Catalog\Domain\Model\Code;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * An article number for a product that is added by hand without one: `BLUE-MUG`, as not every business has them. A file
 * goes by article number, so an import never gets one made up.
 *
 * @internal
 */
final readonly class SkuFromName
{
    private const int MAX_LENGTH = 40;

    public function __construct(
        private ProductRepositoryInterface $products,
    ) {
    }

    public function complete(ProductType $productType, ProductChange $change): ProductChange
    {
        $name = $change->values()['name'] ?? null;
        if ($productType->hasVariants() || trim($change->sku() ?? '') !== '' || ! \is_string($name) || trim($name) === '') {
            return $change;
        }
        $base = trim(substr(strtoupper(str_replace('_', '-', Code::slug($name))), 0, self::MAX_LENGTH), '-');
        $base = $base === '' ? 'P' : $base;
        $sku = $base;
        for ($number = 2; $this->products->skuOwner($sku) !== null; ++$number) {
            $sku = $base . '-' . $number;
        }

        return $change->numbered($sku);
    }
}

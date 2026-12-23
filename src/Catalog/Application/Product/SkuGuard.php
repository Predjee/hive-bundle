<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Sku;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * An article number another product or variant holds is refused before the database would.
 *
 * @internal
 */
final readonly class SkuGuard
{
    public function __construct(
        private ProductRepositoryInterface $products,
    ) {
    }

    /**
     * @param list<string> $ownIds the product and its variants, which may keep their own numbers
     *
     * @throws CatalogRuleViolation
     */
    public function free(?Sku $sku, array $ownIds): ?Sku
    {
        if ($sku === null) {
            return null;
        }
        $owner = $this->products->skuOwner($sku->value);
        if ($owner !== null && ! \in_array($owner, $ownIds, true)) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.sku_taken', [
                '{sku}' => $sku->value,
            ]);
        }

        return $sku;
    }
}

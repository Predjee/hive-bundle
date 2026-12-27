<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Stock;

use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\Variant;

/**
 * The counts a product's form or a file row gives, written after the product so new variants are counted too. A count
 * left out is kept; an empty one stops counting.
 *
 * @internal
 */
final readonly class ProductStock
{
    public function __construct(
        private StockWriter $writer,
    ) {
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function apply(Product $product, ProductChange $change): void
    {
        if (! $product->getProductType()->hasVariants()) {
            if ($change->has('stock')) {
                $this->writer->count($product, null, $change->stock());
            }

            return;
        }
        $byPosition = [];
        foreach ($product->getVariants() as $variant) {
            $byPosition[$variant->getPosition()] = $variant;
        }
        foreach ($change->variantStock() as $position => $onHand) {
            $variant = $byPosition[$position] ?? null;
            if ($variant instanceof Variant) {
                $this->writer->count($product, $variant, $onHand);
            }
        }
    }
}

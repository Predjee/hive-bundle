<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Application\Category\Placements;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\Sku;
use Yiggle\Hive\Catalog\Domain\Model\Variant;

/**
 * The one place a product is written: its own details, its values and its variants, checked as a whole against its
 * type before anything is saved.
 *
 * @internal
 */
final readonly class ProductWriter
{
    public function __construct(
        private ValueWriter $values,
        private VariantWriter $variants,
        private SkuGuard $skus,
        private CompletenessRecorder $completeness,
        private Placements $placements,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws CatalogRuleViolation|InvalidAttributeInput
     */
    public function create(ProductType $productType, ProductChange $change): Product
    {
        $product = Product::create($productType, $this->clock->now());
        $this->apply($product, $change);

        return $product;
    }

    /**
     * Fields left out keep what they have; `variants` given replaces the list.
     *
     * @throws CatalogRuleViolation|InvalidAttributeInput
     */
    public function apply(Product $product, ProductChange $change): void
    {
        $change = $change->beside($product->getOrigin());
        $ownIds = [
            $product->getId(),
            ...array_map(static fn (Variant $variant): string => $variant->getId(), $product->getVariants()),
        ];
        $sku = Sku::optional($change->has('sku') ? $change->sku() : $product->getSku());
        $product->identify($this->skus->free($sku, $ownIds), $change->has('externalId') ? $change->externalId() : $product->getExternalId());
        $product->enable($change->enabled() ?? $product->isEnabled());
        $this->values->write($product, null, $change->values(), $change->locale);
        $variants = $change->variants();
        if ($variants !== null) {
            $this->variants->sync($product, $variants);
        }
        $product->settleSkus();
        foreach ($product->getProductType()->getAttributes() as $link) {
            $product->guardUniqueAmongVariants($link->getAttribute());
        }
        $categories = $change->categories();
        if ($categories !== null) {
            $this->placements->placeProduct($product, $categories);
        }
        $product->touch($this->clock->now());
        $this->completeness->refresh($product);
    }
}

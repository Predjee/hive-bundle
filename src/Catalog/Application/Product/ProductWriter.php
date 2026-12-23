<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Application\Admin\AdminInput;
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
    public function create(ProductType $productType, AdminInput $input): Product
    {
        $product = Product::create($productType, $this->clock->now());
        $this->apply($product, $input);

        return $product;
    }

    /**
     * Fields left out keep what they have; `variants` given replaces the list.
     *
     * @throws CatalogRuleViolation|InvalidAttributeInput
     */
    public function apply(Product $product, AdminInput $input): void
    {
        $ownIds = [$product->getId(), ...array_map(static fn (Variant $variant): string => $variant->getId(), $product->getVariants())];
        $sku = Sku::optional($input->has('sku') ? $input->string('sku') : $product->getSku());
        $product->identify($this->skus->free($sku, $ownIds), $input->has('externalId') ? $input->string('externalId') : $product->getExternalId());
        $product->enable($input->bool('enabled', $product->isEnabled()));
        $this->values->write($product, null, $input->array('values'), $input->locale());
        if ($input->has('variants')) {
            $this->variants->sync($product, array_values(array_filter($input->array('variants'), is_array(...))), $input->locale());
        }
        $product->settleSkus();
        foreach ($product->getProductType()->getAttributes() as $link) {
            $product->guardUniqueAmongVariants($link->getAttribute());
        }
        if ($input->has('categories')) {
            $this->placements->placeProduct($product, array_values(array_filter($input->array('categories'), is_string(...))));
        }
        $product->touch($this->clock->now());
        $this->completeness->refresh($product);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductOrigin;
use Yiggle\Hive\Catalog\Domain\Model\ProductTypeAttribute;
use Yiggle\Hive\Catalog\Domain\Model\Sku;
use Yiggle\Hive\Catalog\Domain\Model\Variant;

/**
 * Brings a product's variants in line with the list an editor saved: listed ones are kept or added in that order,
 * the others go first, so a new variant may take the place of one that goes. A variant's axis values are values of its axis properties, so they are entered like any value.
 *
 * @internal
 */
final readonly class VariantWriter
{
    public function __construct(
        private ValueWriter $values,
        private AttributeTypeRegistry $types,
        private SkuGuard $skus,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param list<VariantChange> $rows
     *
     * @throws CatalogRuleViolation|InvalidAttributeInput
     */
    public function sync(Product $product, array $rows): void
    {
        if ($product->getOrigin()->owns(ProductOrigin::VARIANTS)) {
            $this->writeBeside($product, $rows);

            return;
        }
        $listed = array_fill_keys(array_map(static fn (VariantChange $row): string => (string) $row->id, $rows), true);
        $existing = [];
        foreach ($product->getVariants() as $variant) {
            if (isset($listed[$variant->getId()])) {
                $existing[$variant->getId()] = $variant;
                continue;
            }
            $product->removeVariant($variant);
        }
        foreach (array_values($rows) as $position => $row) {
            $variant = $existing[(string) $row->id] ?? null;
            $axes = $this->axisValues($product, $row->values);
            if ($variant === null) {
                $variant = $product->addVariant($axes, $this->clock->now());
            } else {
                $product->reaxis($variant, $axes);
            }
            $this->apply($product, $variant, $row, $position);
        }
    }

    /**
     * Adds one variant, or changes it, and leaves the product's other variants as they are. Without a value for every
     * axis an existing variant keeps its axis values.
     *
     * @throws CatalogRuleViolation
     */
    public function put(Product $product, ?Variant $variant, VariantChange $change, ?string $newId = null): Variant
    {
        if ($variant !== null && $product->getOrigin()->owns(ProductOrigin::VARIANTS)) {
            $this->values->write($product, $variant, $change->values, $change->locale);

            return $variant;
        }
        $values = $change->values;
        $complete = array_all($product->getProductType()->getAxes(), static fn (ProductTypeAttribute $axis): bool => \array_key_exists($axis->getAttribute()->getCode()->value, $values));
        if ($variant === null) {
            $variant = $product->addVariant($this->axisValues($product, $values), $this->clock->now(), $newId);
        } elseif ($complete) {
            $product->reaxis($variant, $this->axisValues($product, $values));
        }
        $this->apply($product, $variant, $change, $variant->getPosition());
        $product->settleSkus();

        return $variant;
    }

    /**
     * The source says which variants there are; the editors' own properties of them are still theirs.
     *
     * @param list<VariantChange> $rows
     */
    private function writeBeside(Product $product, array $rows): void
    {
        $byId = array_column(array_map(static fn (Variant $variant): array => [$variant->getId(), $variant], $product->getVariants()), 1, 0);
        foreach ($rows as $row) {
            if (isset($byId[(string) $row->id])) {
                $this->values->write($product, $byId[(string) $row->id], $row->values, $row->locale);
            }
        }
    }

    private function apply(Product $product, Variant $variant, VariantChange $change, int $position): void
    {
        $sku = Sku::optional($change->sku) ?? throw CatalogRuleViolation::at('sku', 'yiggle_hive.catalog.error.sku_required');
        $ownIds = [$product->getId(), ...array_map(static fn (Variant $own): string => $own->getId(), $product->getVariants())];
        $variant->identify($this->skus->free($sku, $ownIds), $change->externalId);
        $variant->enable($change->enabled);
        $variant->moveTo($position);
        $variant->touch($this->clock->now());
        $this->values->write($product, $variant, $change->values, $change->locale);
    }

    /**
     * The value of each axis as it is stored: a choice's id, or `1`/`0` for yes or no.
     *
     * @param array<array-key, mixed> $values
     *
     * @return list<string>
     */
    private function axisValues(Product $product, array $values): array
    {
        $axes = [];
        foreach ($product->getProductType()->getAxes() as $axis) {
            $attribute = $axis->getAttribute();
            $value = $this->types->get($attribute->getType())->denormalise($values[$attribute->getCode()->value] ?? null, $attribute->getSettings())->first();
            $axes[] = match ($value?->kind) {
                StorageKind::Option => $value->asString(),
                StorageKind::Boolean => $value->asBoolean() ? '1' : '0',
                default => '',
            };
        }

        return $axes;
    }
}

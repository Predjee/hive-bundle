<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Application\Admin\AdminInput;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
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
     * @param list<array<array-key, mixed>> $rows each `{id?, sku, enabled, externalId, values}`
     *
     * @throws CatalogRuleViolation|InvalidAttributeInput
     */
    public function sync(Product $product, array $rows, string $locale): void
    {
        $listed = array_map(static fn (array $row): string => (string) AdminInput::of($row, $locale)->string('id'), $rows);
        $existing = [];
        foreach ($product->getVariants() as $variant) {
            if (\in_array($variant->getId(), $listed, true)) {
                $existing[$variant->getId()] = $variant;
                continue;
            }
            $product->removeVariant($variant);
        }
        foreach (array_values($rows) as $position => $row) {
            $input = AdminInput::of($row, $locale);
            $variant = $existing[(string) $input->string('id')] ?? null;
            $axes = $this->axisValues($product, $input->array('values'));
            if ($variant === null) {
                $variant = $product->addVariant($axes, $this->clock->now());
            } else {
                $product->reaxis($variant, $axes);
            }
            $this->apply($product, $variant, $input, $position);
        }
    }

    /**
     * Adds one variant, or changes it, and leaves the product's other variants as they are. Without a value for every
     * axis an existing variant keeps its axis values.
     *
     * @throws CatalogRuleViolation
     */
    public function put(Product $product, ?Variant $variant, AdminInput $input, ?string $newId = null): Variant
    {
        $values = $input->array('values');
        $complete = array_all($product->getProductType()->getAxes(), static fn ($axis): bool => \array_key_exists($axis->getAttribute()->getCode()->value, $values));
        if ($variant === null) {
            $variant = $product->addVariant($this->axisValues($product, $values), $this->clock->now(), $newId);
        } elseif ($complete) {
            $product->reaxis($variant, $this->axisValues($product, $values));
        }
        $this->apply($product, $variant, $input, $variant->getPosition());
        $product->settleSkus();

        return $variant;
    }

    private function apply(Product $product, Variant $variant, AdminInput $input, int $position): void
    {
        $sku = Sku::optional($input->string('sku')) ?? throw CatalogRuleViolation::because('yiggle_hive.catalog.error.sku_required');
        $ownIds = [$product->getId(), ...array_map(static fn (Variant $own): string => $own->getId(), $product->getVariants())];
        $variant->identify($this->skus->free($sku, $ownIds), $input->string('externalId'));
        $variant->enable($input->bool('enabled', true));
        $variant->moveTo($position);
        $variant->touch($this->clock->now());
        $this->values->write($product, $variant, $input->array('values'), $input->locale());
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

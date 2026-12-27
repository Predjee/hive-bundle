<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Domain\Model\AttributeMode;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductTypeAttribute;
use Yiggle\Hive\Catalog\Domain\Model\ValueKey;
use Yiggle\Hive\Catalog\Domain\Model\Variant;

/**
 * Reads a product's or a variant's values in one locale, as its type's modes say: a variant reads a shared value from
 * its product, and an overridable one from its product while it has none of its own.
 *
 * @internal
 */
final readonly class ProductValues
{
    public function __construct(
        private AttributeTypeRegistry $types,
    ) {
    }

    /**
     * A product with variants has no value of a property set per variant, so that one is left out.
     *
     * @return array<string, ResolvedValue> by property code, in the type's order
     */
    public function of(Product $product, ?Variant $variant, string $locale): array
    {
        $values = [];
        foreach ($product->getProductType()->getAttributes() as $link) {
            if ($variant === null && ! $link->getMode()->isSetOn($product->getProductType()->productLevel())) {
                continue;
            }
            $values[$link->getAttribute()->getCode()->value] = $this->resolve($product, $variant, $link, $locale);
        }

        return $values;
    }

    /**
     * Each value as the admin reads it, by property code.
     *
     * @return array<string, mixed>
     */
    public function normalised(Product $product, ?Variant $variant, string $locale, bool $withInherited = true): array
    {
        $normalised = [];
        foreach ($this->of($product, $variant, $locale) as $code => $resolved) {
            if ($resolved->inherited && ! $withInherited) {
                continue;
            }
            $normalised[$code] = $resolved->value->isEmpty() ? null : $this->types->get($resolved->attribute->getType())->normalise($resolved->value, $resolved->attribute->getSettings());
        }

        return $normalised;
    }

    private function resolve(Product $product, ?Variant $variant, ProductTypeAttribute $link, string $locale): ResolvedValue
    {
        $attribute = $link->getAttribute();
        $locale = $attribute->isTranslatable() ? $locale : ValueKey::ALL_LOCALES;
        $parts = $this->types->get($attribute->getType())->valueParts($attribute->getSettings());
        $own = $product->valueOf($variant, $attribute, $locale, $parts);
        $fromProduct = $variant !== null && match ($link->getMode()) {
            AttributeMode::Shared => true,
            AttributeMode::PerVariant => false,
            AttributeMode::Overridable => $own->isEmpty(),
        };

        return $fromProduct
            ? new ResolvedValue($attribute, $product->valueOf(null, $attribute, $locale, $parts), true)
            : new ResolvedValue($attribute, $own, false);
    }
}

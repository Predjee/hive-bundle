<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Domain\Model\AttributeMode;
use Yiggle\Hive\Catalog\Domain\Model\CompletenessScore;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductLevel;
use Yiggle\Hive\Catalog\Domain\Model\ProductTypeAttribute;
use Yiggle\Hive\Catalog\Domain\Model\ValueKey;
use Yiggle\Hive\Catalog\Domain\Model\Variant;

/**
 * A variant counts the required values set per variant, its own or for an overridable one its product's; a product
 * counts the required values it holds, and with variants is only complete with one active, complete variant. Never
 * with a fallback locale.
 *
 * @internal
 */
final readonly class CompletenessCalculator
{
    public function __construct(
        private AttributeTypeRegistry $types,
    ) {
    }

    public function score(Product $product, ?Variant $variant, string $locale): CompletenessScore
    {
        $missing = $this->missing($product, $variant, $locale);
        $required = \count($this->required($product, $variant));
        $withVariant = $variant !== null || ! $product->getProductType()->hasVariants() || array_any(
            $product->getVariants(),
            fn (Variant $one): bool => $one->isEnabled() && $this->missing($product, $one, $locale) === [],
        );

        return CompletenessScore::of($required - \count($missing), $required, $withVariant);
    }

    /**
     * @return list<string> the codes of the required properties without a value
     */
    public function missing(Product $product, ?Variant $variant, string $locale): array
    {
        $missing = [];
        foreach ($this->required($product, $variant) as $link) {
            if (! $this->filled($product, $variant, $link, $locale)) {
                $missing[] = $link->getAttribute()->getCode()->value;
            }
        }

        return $missing;
    }

    /**
     * @return list<ProductTypeAttribute>
     */
    private function required(Product $product, ?Variant $variant): array
    {
        $type = $product->getProductType();

        return array_values(array_filter($type->getAttributes(), static fn (ProductTypeAttribute $link): bool => $link->isRequired() && match ($variant) {
            null => $link->getMode()->isSetOn($type->productLevel()),
            default => $link->getMode() !== AttributeMode::Shared && $link->getMode()->isSetOn(ProductLevel::Variant),
        }));
    }

    private function filled(Product $product, ?Variant $variant, ProductTypeAttribute $link, string $locale): bool
    {
        $attribute = $link->getAttribute();
        $locale = $attribute->isTranslatable() ? $locale : ValueKey::ALL_LOCALES;
        $parts = $this->types->get($attribute->getType())->valueParts($attribute->getSettings());
        if (! $product->valueOf($variant, $attribute, $locale, $parts)->isEmpty()) {
            return true;
        }

        return $variant !== null && $link->getMode()->inherits() && ! $product->valueOf(null, $attribute, $locale, $parts)->isEmpty();
    }
}

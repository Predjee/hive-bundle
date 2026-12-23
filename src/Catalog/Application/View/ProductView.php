<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

use Yiggle\Hive\Catalog\Domain\AttributeType\PresentedValue;
use Yiggle\Hive\Catalog\Domain\Model\CompletenessScore;

/**
 * A product or one of its variants, resolved for one locale: each value by its property's mode and, where it is
 * missing, from the next locale of the site. Templates and the frontend read this, never value rows.
 *
 * @api
 */
final readonly class ProductView
{
    /**
     * @param array<string, PresentedValue> $values   by property code, in the product type's order
     * @param list<ProductView>             $variants a product's variants; a variant has none
     */
    public function __construct(
        public ProductIdentity $identity,
        public string $locale,
        public CompletenessScore $completeness,
        private array $values,
        public array $variants = [],
    ) {
    }

    public function id(): string
    {
        return $this->identity->productId;
    }

    public function sku(): ?string
    {
        return $this->identity->sku;
    }

    public function isEnabled(): bool
    {
        return $this->identity->enabled;
    }

    public function name(): string
    {
        return $this->value('name')->text;
    }

    public function value(string $code): PresentedValue
    {
        return $this->values[$code] ?? PresentedValue::none();
    }

    /**
     * @return array<string, PresentedValue> by property code
     */
    public function values(): array
    {
        return $this->values;
    }

    /**
     * Whether the website may show it in this locale: active and complete there.
     */
    public function isShown(): bool
    {
        return $this->identity->enabled && $this->completeness->complete;
    }

    /**
     * @return list<ProductView> the variants the website may show
     */
    public function shownVariants(): array
    {
        return array_values(array_filter($this->variants, static fn (self $variant): bool => $variant->isShown()));
    }

    public function isVariant(): bool
    {
        return $this->identity->variantId !== null;
    }
}

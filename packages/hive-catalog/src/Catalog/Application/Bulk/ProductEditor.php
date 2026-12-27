<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk;

use Yiggle\Hive\Catalog\Application\Category\Placements;
use Yiggle\Hive\Catalog\Application\Product\ValueWriter;
use Yiggle\Hive\Catalog\Application\Stock\StockWriter;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductOrigin;
use Yiggle\Hive\Catalog\Domain\Model\ValueKey;
use Yiggle\Hive\Catalog\Domain\Model\Variant;

/**
 * @internal
 */
final readonly class ProductEditor implements ProductEditorInterface
{
    private const string ERROR = 'yiggle_hive.catalog.bulk.error.';

    public function __construct(
        private Product $product,
        private string $locale,
        private ValueWriter $values,
        private Placements $placements,
        private StockWriter $stock,
    ) {
    }

    #[\Override]
    public function id(): string
    {
        return $this->product->getId();
    }

    #[\Override]
    public function productTypeCode(): string
    {
        return $this->product->getProductType()->getCode()->value;
    }

    #[\Override]
    public function has(string $propertyCode): bool
    {
        return $this->attribute($propertyCode) !== null;
    }

    #[\Override]
    public function setValue(string $propertyCode, mixed $input): void
    {
        $attribute = $this->attribute($propertyCode) ?? throw BulkRefusal::because(self::ERROR . 'property_not_in_type');
        $link = $this->product->getProductType()->find($attribute);
        if ($link?->isAxis() === true) {
            throw BulkRefusal::because(self::ERROR . 'axis');
        }
        $locale = $attribute->isTranslatable() ? $this->locale : ValueKey::ALL_LOCALES;
        self::refusing(function () use ($attribute, $input, $locale, $link): void {
            $this->product->getOrigin()->guardProperty($attribute->getCode()->value);
            if ($link?->getMode()->isSetOn($this->product->getProductType()->productLevel()) !== false) {
                $this->values->set($this->product, null, $attribute, $input, $locale);

                return;
            }
            foreach ($this->product->getVariants() as $variant) {
                $this->values->set($this->product, $variant, $attribute, $input, $locale);
            }
        });
    }

    #[\Override]
    public function clearValue(string $propertyCode): void
    {
        if ($propertyCode === Attribute::NAME) {
            throw BulkRefusal::because(self::ERROR . 'name_required');
        }
        $this->setValue($propertyCode, null);
    }

    #[\Override]
    public function activate(bool $active): void
    {
        $this->guard(ProductOrigin::ENABLED);
        $this->product->enable($active);
    }

    #[\Override]
    public function addToCategories(array $categoryIds): void
    {
        $this->guard(ProductOrigin::CATEGORIES);
        self::refusing(fn () => $this->placements->placeProduct($this->product, array_values(array_unique([...$this->placements->categoriesOf($this->product), ...$categoryIds]))));
    }

    #[\Override]
    public function removeFromCategories(array $categoryIds): void
    {
        $this->guard(ProductOrigin::CATEGORIES);
        $this->placements->placeProduct($this->product, array_values(array_diff($this->placements->categoriesOf($this->product), $categoryIds)));
    }

    #[\Override]
    public function setStock(?int $units): void
    {
        self::refusing(function () use ($units): void {
            foreach ($this->items() as $variant) {
                $this->stock->count($this->product, $variant, $units);
            }
        });
    }

    #[\Override]
    public function adjustStock(int $units): void
    {
        self::refusing(function () use ($units): void {
            foreach ($this->items() as $variant) {
                $this->stock->adjust($variant?->getId() ?? $this->product->getId(), $units);
            }
        });
    }

    public function product(): Product
    {
        return $this->product;
    }

    /**
     * What is counted: each variant, or the product itself (null) when it has none.
     *
     * @return list<?Variant>
     */
    private function items(): array
    {
        return $this->product->getProductType()->hasVariants() ? $this->product->getVariants() : [null];
    }

    private function guard(string $field): void
    {
        self::refusing(fn () => $this->product->getOrigin()->guard($field));
    }

    private function attribute(string $code): ?Attribute
    {
        foreach ($this->product->getProductType()->getAttributes() as $link) {
            if ($link->getAttribute()->getCode()->value === $code) {
                return $link->getAttribute();
            }
        }

        return null;
    }

    /**
     * The catalogue's own refusals become the job's, with the same reason.
     */
    private static function refusing(\Closure $change): void
    {
        try {
            $change();
        } catch (CatalogRuleViolation|InvalidAttributeInput $refused) {
            throw BulkRefusal::because($refused->getMessage(), $refused->parameters);
        }
    }
}

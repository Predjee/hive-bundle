<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ValueKey;
use Yiggle\Hive\Catalog\Domain\Model\Variant;

/**
 * Sets what an editor entered for the properties of a product or a variant: each value through its type, its choices
 * from the property, its references existing and, where asked, no other product having it.
 *
 * @internal
 */
final readonly class ValueWriter
{
    public function __construct(
        private AttributeTypeRegistry $types,
        private CatalogReferencesInterface $references,
        private UniqueValuesInterface $unique,
    ) {
    }

    /**
     * @param array<array-key, mixed> $values property code => input; a property left out keeps its value, and so
     *                                        does one the product's source fills in
     *
     * @throws CatalogRuleViolation|InvalidAttributeInput
     */
    public function write(Product $product, ?Variant $variant, array $values, string $locale): void
    {
        foreach ($product->getProductType()->getAttributes() as $link) {
            $attribute = $link->getAttribute();
            if (! \array_key_exists($attribute->getCode()->value, $values) || $product->getOrigin()->ownsProperty($attribute->getCode()->value)) {
                continue;
            }
            $this->set($product, $variant, $attribute, $values[$attribute->getCode()->value], $attribute->isTranslatable() ? $locale : ValueKey::ALL_LOCALES);
        }
    }

    /**
     * @throws CatalogRuleViolation|InvalidAttributeInput
     */
    public function set(Product $product, ?Variant $variant, Attribute $attribute, mixed $input, string $locale): void
    {
        $type = $this->types->get($attribute->getType());
        $settings = $attribute->getSettings();
        $value = $type->denormalise($input, $settings);
        $choices = [];
        foreach ($attribute->getChoices() as $choice) {
            $choices[$choice->getId()] = $choice;
        }
        $this->check($variant?->getId() ?? $product->getId(), $attribute, $locale, $value, $choices);
        $product->setValue($variant, $attribute, $locale, $value, $type->valueParts($settings), static fn (string $id): AttributeOption => $choices[$id]);
    }

    /**
     * @param array<string, AttributeOption> $choices by id
     *
     * @throws InvalidAttributeInput
     */
    private function check(string $ownerId, Attribute $attribute, string $locale, AttributeValue $value, array $choices): void
    {
        $references = [];
        foreach (array_merge([], ...array_values($value->toParts())) as $item) {
            if ($item->kind === StorageKind::Option && ! isset($choices[$item->asString()])) {
                throw InvalidAttributeInput::because('yiggle_hive.catalog.error.invalid_choice');
            }
            if ($item->kind === StorageKind::Reference) {
                $references[(string) $item->referenceKind][] = $item->asString();
            }
            $this->checkUnique($ownerId, $attribute, $locale, $item);
        }
        $this->checkReferences($references);
    }

    /**
     * @param array<string, list<string>> $references ids by kind
     */
    private function checkReferences(array $references): void
    {
        foreach ($references as $kind => $ids) {
            if ($this->references->missing($kind, $ids) !== []) {
                throw InvalidAttributeInput::because('yiggle_hive.catalog.error.invalid_reference');
            }
        }
    }

    private function checkUnique(string $ownerId, Attribute $attribute, string $locale, StoredValue $value): void
    {
        if ($attribute->hasUniqueValues() && $this->unique->takenElsewhere($attribute, $locale, $value, $ownerId)) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.value_taken', [
                '{property}' => $attribute->getLabels()->first(),
            ]);
        }
    }
}

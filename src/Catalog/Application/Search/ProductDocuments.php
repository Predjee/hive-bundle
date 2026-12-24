<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Search;

use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Application\Category\Placements;
use Yiggle\Hive\Catalog\Application\Product\CompletenessCalculator;
use Yiggle\Hive\Catalog\Application\Product\ProductValues;
use Yiggle\Hive\Catalog\Application\Stock\Availability;
use Yiggle\Hive\Catalog\Domain\AttributeType\FilterKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;

/**
 * A product's search document in a locale, with the values of its active variants; marked shown when the website
 * shows it there, so the admin finds every product and the website only those.
 *
 * @internal
 */
final readonly class ProductDocuments
{
    public function __construct(
        private ProductValues $values,
        private AttributeTypeRegistry $types,
        private CompletenessCalculator $completeness,
        private Placements $placements,
        private CategoryRepositoryInterface $categories,
        private Availability $availability,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function of(Product $product, string $locale): array
    {
        $document = [
            CatalogIndexFields::ID => CatalogIndexFields::id($product->getId(), $locale),
            CatalogIndexFields::PRODUCT => $product->getId(),
            CatalogIndexFields::LOCALE => $locale,
            CatalogIndexFields::PRODUCT_TYPE => $product->getProductType()->getId(),
            CatalogIndexFields::CATEGORIES => $this->categoriesOf($product),
            CatalogIndexFields::NAME => '',
            CatalogIndexFields::TEXT => [],
            CatalogIndexFields::VALUES => [],
            CatalogIndexFields::SHOWN => $product->isEnabled() && $this->completeness->score($product, null, $locale)->complete,
            CatalogIndexFields::AVAILABLE => $this->availability->of($product)['product'],
        ];
        $active = array_filter($product->getVariants(), static fn (Variant $variant): bool => $variant->isEnabled());
        foreach ([null, ...$active] as $owner) {
            foreach ($this->values->of($product, $owner, $locale) as $resolved) {
                $document = $this->add($document, $resolved->attribute, $resolved->value->toParts());
            }
        }
        $document[CatalogIndexFields::NAME] = (string) ($this->values->normalised($product, null, $locale)['name'] ?? '');

        return self::withSortNumbers(array_map(static fn (mixed $field): mixed => \is_array($field) ? array_values(array_unique($field)) : $field, $document));
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array<string, mixed>
     */
    private static function withSortNumbers(array $document): array
    {
        foreach ($document as $field => $numbers) {
            if (str_starts_with($field, 'number_') && \is_array($numbers) && $numbers !== []) {
                $document[CatalogIndexFields::sortNumber((int) substr($field, \strlen('number_')))] = min($numbers);
            }
        }

        return $document;
    }

    /**
     * @param array<string, mixed>             $document
     * @param array<string, list<StoredValue>> $parts
     *
     * @return array<string, mixed>
     */
    private function add(array $document, Attribute $attribute, array $parts): array
    {
        $filter = $attribute->getFiltering()->isOn() ? $this->types->get($attribute->getType())->filterKind($attribute->getSettings()) : FilterKind::None;
        $codes = [];
        foreach ($attribute->getChoices() as $choice) {
            $codes[$choice->getId()] = $choice->getCode();
        }
        foreach (array_merge([], ...array_values($parts)) as $value) {
            $document = self::addValue($document, $attribute, $filter, $value, $codes);
        }

        return $document;
    }

    /**
     * @param array<string, mixed>  $document
     * @param array<string, string> $codes option id => code
     *
     * @return array<string, mixed>
     */
    private static function addValue(array $document, Attribute $attribute, FilterKind $filter, StoredValue $value, array $codes): array
    {
        if ($value->kind === StorageKind::String || $value->kind === StorageKind::Text) {
            $document[CatalogIndexFields::TEXT][] = trim(strip_tags($value->asString()));
        }
        $slot = $attribute->getFiltering()->searchSlot();
        if ($filter === FilterKind::Range && $slot !== null && $value->kind === StorageKind::Integer) {
            $document[CatalogIndexFields::number($slot)][] = $value->asInteger();
        }
        $token = $filter === FilterKind::Choice ? self::token($value, $codes) : null;
        if ($token !== null) {
            $document[CatalogIndexFields::VALUES][] = CatalogIndexFields::token($attribute->getCode()->value, $token);
        }

        return $document;
    }

    /**
     * @param array<string, string> $codes option id => code
     */
    private static function token(StoredValue $value, array $codes): ?string
    {
        return match ($value->kind) {
            StorageKind::Option => $codes[$value->asString()] ?? null,
            StorageKind::Boolean => $value->asBoolean() ? '1' : '0',
            StorageKind::String => mb_strtolower($value->asString()),
            default => null,
        };
    }

    /**
     * The product's categories and their ancestors, so a category finds the products below it.
     *
     * @return list<string>
     */
    private function categoriesOf(Product $product): array
    {
        $ids = [];
        foreach ($this->placements->categoriesOf($product) as $id) {
            $path = $this->categories->get($id)?->getPath() ?? '';
            array_push($ids, ...array_filter(explode('/', $path)));
        }

        return array_values(array_unique($ids));
    }
}

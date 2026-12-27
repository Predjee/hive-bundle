<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Search;

use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Application\Category\Placements;
use Yiggle\Hive\Catalog\Application\Channel\Visibility;
use Yiggle\Hive\Catalog\Application\Fit\FitProperties;
use Yiggle\Hive\Catalog\Application\Product\ProductValues;
use Yiggle\Hive\Catalog\Application\Stock\Availability;
use Yiggle\Hive\Catalog\Domain\AttributeType\FilterKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\Variant;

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
        private Visibility $visibility,
        private Placements $placements,
        private Availability $availability,
        private SearchNumbers $numbers,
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
            CatalogIndexFields::CATEGORIES => $this->placements->withAncestors($product),
            CatalogIndexFields::NAME => '',
            CatalogIndexFields::TEXT => [],
            CatalogIndexFields::VALUES => [],
            CatalogIndexFields::FITS => [],
            CatalogIndexFields::SHOWN => $this->visibility->isShown($product, $locale),
            CatalogIndexFields::CHANNELS => $this->visibility->channelsOf($product),
            CatalogIndexFields::AVAILABLE => $this->availability->of($product)['product'],
        ];
        $active = array_filter($product->getVariants(), static fn (Variant $variant): bool => $variant->isEnabled());
        foreach ([null, ...$active] as $owner) {
            array_push($document[CatalogIndexFields::TEXT], ...ArticleNumbers::spellings((string) ($owner ?? $product)->getSku()));
            foreach ($this->values->of($product, $owner, $locale) as $resolved) {
                $document = $this->add($document, $resolved->attribute, $resolved->value->toParts());
            }
        }
        $document[CatalogIndexFields::FITS] = $this->withThoseThatFitAll($product->getProductType(), $document[CatalogIndexFields::FITS]);
        $document[CatalogIndexFields::NAME] = (string) ($this->values->normalised($product, null, $locale)['name'] ?? '');

        return self::withSortNumbers(array_map(static fn (mixed $field): mixed => \is_array($field) ? array_values(array_unique($field)) : $field, $document)) + $this->numbers->document($product);
    }

    /**
     * A product that names nothing can fit everything, when its property says so.
     *
     * @param list<string> $fits
     *
     * @return list<string>
     */
    private function withThoseThatFitAll(ProductType $type, array $fits): array
    {
        foreach ($type->getAttributes() as $link) {
            $attribute = $link->getAttribute();
            $code = $attribute->getCode()->value;
            if ($attribute->getSettings()->bool(FitProperties::FITS_ALL) && ! array_any($fits, static fn (string $token): bool => str_starts_with($token, $code . ':'))) {
                $fits[] = CatalogIndexFields::token($code, CatalogIndexFields::EVERYTHING);
            }
        }

        return $fits;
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
            array_push($document[CatalogIndexFields::TEXT], ...ArticleNumbers::spellings(trim(strip_tags($value->asString()))));
        }
        $slot = $attribute->getFiltering()->searchSlot();
        if ($filter === FilterKind::Range && $slot !== null && $value->kind === StorageKind::Integer) {
            $document[CatalogIndexFields::number($slot)][] = $value->asInteger();
        }
        if ($filter === FilterKind::Fit) {
            $document[CatalogIndexFields::FITS][] = CatalogIndexFields::token($attribute->getCode()->value, $value->asString());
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
            StorageKind::String => $value->asString(),
            default => null,
        };
    }
}

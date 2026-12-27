<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Fit;

use Yiggle\Hive\Catalog\Application\Website\FilterableProperties;
use Yiggle\Hive\Catalog\Domain\AttributeType\FilterKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\ValuePart;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\ProductTypeAttribute;
use Yiggle\Hive\Catalog\Domain\Model\ValueKey;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * The properties that say what a product fits, which types of product that can be, and what visitors are asked to say
 * which one they have.
 *
 * @internal
 */
final readonly class FitProperties
{
    public const string PRODUCT_TYPES = 'productTypes';

    /**
     * A product that names nothing fits everything.
     */
    public const string FITS_ALL = 'fitsAll';

    /**
     * Whose pages are made again when a product changes; those of more follow when their cache ends.
     */
    private const int PAGES = 200;

    public function __construct(
        private FilterableProperties $properties,
        private ProductTypeRepositoryInterface $productTypes,
    ) {
    }

    /**
     * @param list<string>|null $offered the filters a page offers, null for every one
     *
     * @return array<string, Attribute> by code
     */
    public function all(?array $offered = null): array
    {
        return $this->properties->ofKind(FilterKind::Fit, $offered);
    }

    /**
     * @return array<string, Attribute> by code, those that can name a product of this type
     */
    public function naming(string $typeCode): array
    {
        return array_filter($this->all(), fn (Attribute $attribute): bool => array_any($this->subjectTypes($attribute), static fn (ProductType $type): bool => $type->getCode()->value === $typeCode));
    }

    /**
     * @return list<string> the ids of the first products it names as what it fits
     */
    public function namedBy(Product $product): array
    {
        $ids = [];
        foreach (array_filter($this->all(), static fn (Attribute $attribute): bool => $product->getProductType()->find($attribute) !== null) as $attribute) {
            foreach ([null, ...$product->getVariants()] as $owner) {
                $named = $product->valueOf($owner, $attribute, ValueKey::ALL_LOCALES, [ValuePart::single(StorageKind::Reference)])->all();
                array_push($ids, ...array_map(static fn (StoredValue $one): string => $one->asString(), $named));
            }
        }

        return \array_slice(array_values(array_unique($ids)), 0, self::PAGES);
    }

    /**
     * @return list<ProductType>
     */
    public function subjectTypes(Attribute $attribute): array
    {
        return array_values(array_filter(array_map($this->productTypes->get(...), $attribute->getSettings()->strings(self::PRODUCT_TYPES))));
    }

    /**
     * What a visitor answers, in the order of the product type: the properties of the subject that can be filtered on
     * and have a list to pick from.
     *
     * @return array<string, Attribute> by code
     */
    public function questions(Attribute $attribute): array
    {
        $questions = [];
        foreach ($this->subjectTypes($attribute) as $type) {
            foreach (array_map(static fn (ProductTypeAttribute $link): Attribute => $link->getAttribute(), $type->getAttributes()) as $one) {
                if ($this->properties->kind($one) === FilterKind::Choice || $this->properties->asksNumber($one)) {
                    $questions[$one->getCode()->value] = $one;
                }
            }
        }

        return $questions;
    }

    public function question(Attribute $attribute): FinderQuestion
    {
        return new FinderQuestion($attribute->getId(), $this->properties->storage($attribute), $this->properties->spansNumbers($attribute));
    }

    public function search(Attribute $attribute, string $locale): SubjectSearch
    {
        return new SubjectSearch($locale, array_map(static fn (ProductType $type): string => $type->getId(), $this->subjectTypes($attribute)));
    }
}

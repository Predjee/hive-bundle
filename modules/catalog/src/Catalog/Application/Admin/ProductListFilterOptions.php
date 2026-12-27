<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * What the product list can be filtered on, read when asked so it follows the catalogue's setup: the product types,
 * the categories as a path, and every filterable property with choices.
 *
 * @internal
 */
final readonly class ProductListFilterOptions
{
    public function __construct(
        private ProductTypeRepositoryInterface $productTypes,
        private CategoryRepositoryInterface $categories,
        private AttributeRepositoryInterface $attributes,
    ) {
    }

    /**
     * @return array<string, string> id => label
     */
    public function productTypes(string $locale): array
    {
        return self::options($this->productTypes->all(), static fn (ProductType $type): array => [$type->getId(), $type->getLabels()->in($locale) ?? $type->getLabels()->first()]);
    }

    /**
     * @return array<string, string> id => path
     */
    public function categories(string $locale): array
    {
        return self::options($this->categories->all(), static fn (Category $category): array => [$category->getId(), self::categoryPath($category, $locale)]);
    }

    /**
     * @return list<array{key: string, label: string, options: array<string, string>}> key as the filter names it
     */
    public function properties(string $locale): array
    {
        $properties = [];
        foreach ($this->attributes->all() as $attribute) {
            if ($attribute->getFiltering()->isOn() && $attribute->getChoices() !== []) {
                $properties[] = [
                    'key' => ProductListFilter::PROPERTY_PREFIX . $attribute->getCode()->value,
                    'label' => $attribute->getLabels()->in($locale) ?? $attribute->getLabels()->first(),
                    'options' => self::options($attribute->getChoices(), static fn (AttributeOption $choice): array => [$choice->getId(), $choice->getLabels()->in($locale) ?? $choice->getLabels()->first()]),
                ];
            }
        }

        return $properties;
    }

    /**
     * "Posters › Nature", so a subcategory is told apart from one with the same name elsewhere.
     */
    private static function categoryPath(Category $category, string $locale): string
    {
        $names = [];
        for ($one = $category; $one !== null; $one = $one->getParent()) {
            array_unshift($names, $one->getNames()->in($locale) ?? $one->getNames()->first());
        }

        return implode(' › ', $names);
    }

    /**
     * @template T
     *
     * @param list<T>                            $items
     * @param callable(T): array{string, string} $option id and label
     *
     * @return array<string, string>
     */
    private static function options(array $items, callable $option): array
    {
        $options = [];
        foreach ($items as $item) {
            [$id, $label] = $option($item);
            $options[$id] = $label;
        }

        return $options;
    }
}

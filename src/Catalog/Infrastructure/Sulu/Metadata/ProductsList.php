<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter as Filter;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListInterface;

/**
 * The product list, with a filter on type, active, completeness, category and every filterable property with
 * choices; their options are read when the list opens, so they follow the catalogue's setup.
 *
 * @internal
 */
final readonly class ProductsList implements AdminListInterface
{
    private const string LABEL = 'yiggle_hive.catalog.product.';

    private const array YES_NO = [
        Filter::YES => self::LABEL . 'filter_yes',
        Filter::NO => self::LABEL . 'filter_no',
    ];

    public function __construct(
        private ProductTypeRepositoryInterface $productTypes,
        private CategoryRepositoryInterface $categories,
        private AttributeRepositoryInterface $attributes,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return CatalogAdminKeys::RESOURCE_KEY_PRODUCTS;
    }

    #[\Override]
    public function build(AdminListBuilder $list): void
    {
        $locale = $list->locale();
        $list->column('image', self::LABEL . 'picture')->visible()->notSortable()->type('hive_thumbnail')->shrink();
        $list->column('name', self::LABEL . 'name')->alwaysVisible()->searchable()->notSortable();
        $list->column('sku', self::LABEL . 'sku')->alwaysVisible()->searchable()->notSortable()->shrink();
        $list->column(Filter::PRODUCT_TYPE, self::LABEL . 'product_type')->alwaysVisible()->notSortable()->shrink()
            ->filterOptions(self::options($this->productTypes->all(), static fn (ProductType $type): array => [$type->getId(), $type->getLabels()->in($locale) ?? $type->getLabels()->first()]));
        $list->column('variants', self::LABEL . 'variants')->alwaysVisible()->notSortable()->shrink();
        $list->column(Filter::ENABLED, self::LABEL . 'enabled')->alwaysVisible()->notSortable()->type('bool')->shrink()->filterOptions(self::YES_NO);
        $list->column('completeness', self::LABEL . 'completeness')->alwaysVisible()->notSortable()->type('hive_completeness')->shrink();
        $list->column('incompleteIn', self::LABEL . 'incomplete_in')->visible()->notSortable()->shrink();
        $list->column(Filter::COMPLETE, self::LABEL . 'complete')->notSortable()->type('bool')->filterOptions(self::YES_NO);
        $list->column(Filter::CATEGORY, self::LABEL . 'category')->neverVisible()->notSortable()
            ->filterOptions(self::options($this->categories->all(), fn (Category $category): array => [$category->getId(), $this->categoryPath($category, $locale)]));
        foreach ($this->attributes->all() as $attribute) {
            if ($attribute->isFilterable() && $attribute->getChoices() !== []) {
                $this->propertyFilter($list, $attribute, $locale);
            }
        }
    }

    private function propertyFilter(AdminListBuilder $list, Attribute $attribute, string $locale): void
    {
        $list->column(Filter::PROPERTY_PREFIX . $attribute->getCode()->value, $attribute->getLabels()->in($locale) ?? $attribute->getLabels()->first())
            ->neverVisible()
            ->notSortable()
            ->filterOptions(self::options($attribute->getChoices(), static fn (AttributeOption $choice): array => [$choice->getId(), $choice->getLabels()->in($locale) ?? $choice->getLabels()->first()]));
    }

    /**
     * "Posters › Nature", so a subcategory is told apart from one with the same name elsewhere.
     */
    private function categoryPath(Category $category, string $locale): string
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
     * @param list<T>                                $items
     * @param callable(T): array{string, string}     $option id and label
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

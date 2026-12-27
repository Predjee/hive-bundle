<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter as Filter;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilterOptions;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListInterface;

/**
 * The product list Sulu's product selection field shows, with a filter on type, active, completeness, category and
 * every filterable property with choices.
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
        private ProductListFilterOptions $options,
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
        $list->column(Filter::PRODUCT_TYPE, self::LABEL . 'product_type')->alwaysVisible()->notSortable()->shrink()->filterOptions($this->options->productTypes($locale));
        $list->column('variants', self::LABEL . 'variants')->alwaysVisible()->notSortable()->shrink();
        $list->column(Filter::ENABLED, self::LABEL . 'enabled')->alwaysVisible()->notSortable()->type('bool')->shrink()->filterOptions(self::YES_NO);
        $list->column('completeness', self::LABEL . 'completeness')->alwaysVisible()->notSortable()->type('hive_completeness')->shrink();
        $list->column('incompleteIn', self::LABEL . 'incomplete_in')->visible()->notSortable()->shrink();
        $list->column(Filter::COMPLETE, self::LABEL . 'complete')->notSortable()->type('bool')->filterOptions(self::YES_NO);
        $list->column(Filter::CATEGORY, self::LABEL . 'category')->neverVisible()->notSortable()->filterOptions($this->options->categories($locale));
        foreach ($this->options->properties($locale) as $property) {
            $list->column($property['key'], $property['label'])->neverVisible()->notSortable()->filterOptions($property['options']);
        }
    }
}

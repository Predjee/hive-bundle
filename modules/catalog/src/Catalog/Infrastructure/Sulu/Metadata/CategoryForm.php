<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;

/**
 * A category: its name and URL part in the form's language, and its products in the order it lists them.
 *
 * @internal
 */
final readonly class CategoryForm implements AdminFormInterface
{
    private const string SEARCH = 'yiggle_hive.catalog.search.';

    private const string LABEL = 'yiggle_hive.catalog.category.';

    #[\Override]
    public static function key(): string
    {
        return CatalogAdminKeys::RESOURCE_KEY_CATEGORIES;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $form->text('name', self::LABEL . 'name')->required()->colspan(6);
        $form->text('slug', self::LABEL . 'slug')->colspan(6)->help(self::LABEL . 'slug_info');
        $form->number('position', self::LABEL . 'position')->colspan(6)->param('min', 0)->help(self::LABEL . 'position_info');
        $form->field('products', CatalogAdminKeys::PRODUCT_SELECTION, self::LABEL . 'products')->help(self::LABEL . 'products_info');
        $form->select('filters', self::LABEL . 'filters')->help(self::LABEL . 'filters_info')->choicesFrom(FilterValuesProvider::class);
        $search = $form->section('search')->title(self::SEARCH . 'section');
        $search->field('searchSnippet', CatalogAdminKeys::SEARCH_SNIPPET)->param('title_field', 'name')->param('slug_field', 'slug');
        $search->text('seoTitle', self::SEARCH . 'title')->help(self::SEARCH . 'title_info');
        $search->textArea('seoDescription', self::SEARCH . 'description')->help(self::SEARCH . 'category_description_info');
        $search->switch('seoNoIndex', self::SEARCH . 'no_index')->colspan(6)->help(self::SEARCH . 'no_index_info');
        $search->switch('seoHideInSitemap', self::SEARCH . 'hide_in_sitemap')->colspan(6)->help(self::SEARCH . 'hide_in_sitemap_info');
        AdvancedFields::add($form, hasCode: false);
    }
}

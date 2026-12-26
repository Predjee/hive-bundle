<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

/**
 * @internal
 */
final class CatalogAdminKeys
{
    public const string PRODUCTS_SECURITY_CONTEXT = 'yiggle.hive.catalog.products';

    public const string CATEGORIES_SECURITY_CONTEXT = 'yiggle.hive.catalog.categories';

    public const string SETUP_SECURITY_CONTEXT = 'yiggle.hive.catalog.setup';

    public const string NAVIGATION_CATALOG = 'yiggle_hive.catalog.navigation.catalog';

    public const string NAVIGATION_SETUP = 'yiggle_hive.catalog.navigation.setup';

    public const string RESOURCE_KEY_TABS = 'hive_catalog_tabs';

    public const string RESOURCE_KEY_PROPERTIES = 'hive_catalog_properties';

    public const string RESOURCE_KEY_PRODUCT_TYPES = 'hive_catalog_product_types';

    public const string ATTRIBUTE_BLOCK = 'attribute';

    public const string VARIANT_BLOCK = 'variant';

    public const string FORM_BULK_EDIT = 'hive_catalog_bulk_edit';

    public const string BULK_EDIT_VIEW_TYPE = 'yiggle_hive.catalog_bulk_edit';

    public const string IMPORT_VIEW_TYPE = 'yiggle_hive.catalog_import';

    public const string COPY_TOOLBAR_ACTION = 'yiggle_hive.catalog_copy';

    public const string SAVE_BAR_TOOLBAR_ACTION = 'yiggle_hive.catalog_product_save_bar';

    public const string COPY_LANGUAGE_TOOLBAR_ACTION = 'yiggle_hive.catalog_copy_language';

    public const string CATEGORY_MOVE_TOOLBAR_ACTION = 'yiggle_hive.catalog_category_move';

    public const string CATEGORY_ADD_BELOW_TOOLBAR_ACTION = 'yiggle_hive.catalog_category_add_below';

    public const string RESOURCE_KEY_PRODUCTS = 'hive_catalog_products';

    public const string FORM_PRODUCT_ADD = 'hive_catalog_product_add';

    public const string FORM_PRODUCT = 'hive_catalog_product';

    /**
     * Makes a product's missing variants from the values chosen per axis, on the product's page.
     */
    public const string VARIANT_MAKER = 'hive_variant_maker';

    /**
     * A product's variants as a table of their values, article numbers, stock and state, with Sulu's blocks for the rest.
     */
    public const string VARIANT_TABLE = 'hive_variant_table';

    /**
     * The search result a product or category page gets, shown while its search engine texts are typed.
     */
    public const string SEARCH_SNIPPET = 'hive_search_snippet';

    /**
     * A product's categories: chosen from the tree by path, or created where they are chosen.
     */
    public const string CATEGORY_PICKER = 'hive_category_picker';

    /**
     * A choice property's value: chosen from its choices, or a new choice created where it is chosen.
     */
    public const string CHOICE_FIELD = 'hive_catalog_choice';

    /**
     * The product type of a new product: chosen, or a new type created where it is chosen.
     */
    public const string PRODUCT_TYPE_FIELD = 'hive_product_type_choice';

    /**
     * A product type's property, chosen or made where it is chosen.
     */
    public const string PROPERTY_FIELD = 'hive_catalog_property_choice';

    /**
     * The admin's product selection field; variants are linked through the API.
     */
    public const string PRODUCT_SELECTION = 'hive_catalog_product_selection';

    public const string PRODUCTS_LIST_VIEW = 'yiggle_hive.catalog.products';

    public const string PRODUCTS_VIEW_TYPE = 'yiggle_hive.catalog_products';

    public const string CATEGORIES_VIEW_TYPE = 'yiggle_hive.catalog_categories';

    public const string NAVIGATION_PRODUCTS = 'yiggle_hive.catalog.navigation.products';

    public const string NAVIGATION_CATEGORIES = 'yiggle_hive.catalog.navigation.categories';

    public const string RESOURCE_KEY_CATEGORIES = 'hive_catalog_categories';

    public const string CATEGORY_SELECTION = 'hive_catalog_category_selection';

    public const string CATEGORIES_LIST_VIEW = 'yiggle_hive.catalog.categories';

    public const string SETUP_VIEW = 'yiggle_hive.catalog.setup';

    public const string TABS_LIST_VIEW = self::SETUP_VIEW . '.tabs';

    public const string PROPERTIES_LIST_VIEW = self::SETUP_VIEW . '.properties';

    public const string PRODUCT_TYPES_LIST_VIEW = self::SETUP_VIEW . '.product_types';

    private function __construct()
    {
    }
}

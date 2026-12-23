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

    public const string SETUP_VIEW = 'yiggle_hive.catalog.setup';

    public const string TABS_LIST_VIEW = self::SETUP_VIEW . '.tabs';

    public const string PROPERTIES_LIST_VIEW = self::SETUP_VIEW . '.properties';

    public const string PRODUCT_TYPES_LIST_VIEW = self::SETUP_VIEW . '.product_types';

    private function __construct()
    {
    }
}

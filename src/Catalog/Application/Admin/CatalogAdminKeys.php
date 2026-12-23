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

    private function __construct()
    {
    }
}

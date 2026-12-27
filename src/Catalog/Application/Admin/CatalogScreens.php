<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

/**
 * Screens of the catalogue, for a link from elsewhere. An admin view needs the attribute `locale`.
 *
 * @api
 */
final class CatalogScreens
{
    public const string PRODUCTS = CatalogAdminKeys::PRODUCTS_LIST_VIEW;

    /**
     * One product; it needs its `id` too.
     */
    public const string PRODUCT = CatalogAdminKeys::PRODUCTS_LIST_VIEW . '.edit';

    /**
     * The route of the page on the website with every product, needing the parameter `_locale`.
     */
    public const string PRODUCTS_PAGE = 'hive_catalog_search_in';

    private function __construct()
    {
    }
}

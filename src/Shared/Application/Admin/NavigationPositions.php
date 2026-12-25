<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin;

/**
 * Where Yiggle Hive's items sit among Sulu's own: daily work before setup under *Sales*, the house style first and
 * the technical processing screen last under *Settings*. Sulu places roles at 10, categories at 20, labels at 30 and
 * activities and trash at 100.
 *
 * @internal
 */
final class NavigationPositions
{
    public const int CATALOG = 36;

    /**
     * After the business menus, before Sulu's own Settings.
     */
    public const int HIVE_SETTINGS = 90;

    /**
     * Opens *Sales*: what a shop does every day.
     */
    public const int ORDERS = 5;

    public const int INVOICES = 10;

    public const int DISCOUNT_CODES = 20;

    public const int CHECKOUT = 30;

    public const int DELIVERY = 40;

    public const int WITHDRAWAL = 50;

    public const int CATALOG_PRODUCTS = 10;

    public const int CATALOG_CATEGORIES = 20;

    /**
     * Product types and properties set up the catalogue, so they sit in it, after the daily work.
     */
    public const int CATALOG_SETUP = 30;

    public const int SHOP_SETTINGS = 10;

    public const int HOUSE_STYLE = 20;

    public const int INVOICE_LAYOUT = 30;

    /**
     * Under Sulu's Settings, with the other technical tools.
     */
    public const int PROCESSING = 100;

    private function __construct()
    {
    }
}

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

    public const int INVOICES = 10;

    public const int DISCOUNT_CODES = 20;

    public const int INVOICE_LAYOUT = 30;

    public const int SHOP_SETTINGS = 40;

    public const int HOUSE_STYLE = 5;

    public const int CATALOG_SETUP = 50;

    public const int PROCESSING = 95;

    private function __construct()
    {
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin;

/**
 * @api
 */
final class OrderingAdminKeys
{
    /**
     * For every form, so apart from the payment context that object permissions narrow per form.
     */
    public const string SHOP_SETTINGS_SECURITY_CONTEXT = 'yiggle.hive.shop_settings';

    /**
     * What the business earns, so apart from the orders and invoices themselves.
     */
    public const string SALES_REPORT_SECURITY_CONTEXT = 'yiggle.hive.sales_report';

    public const string SALES_REPORT_VIEW = 'yiggle_hive.sales_report';

    public const string NAVIGATION_SALES_REPORT = 'yiggle_hive.commerce.navigation.sales_report';

    public const string RESOURCE_KEY_SHOP_SETTINGS = 'hive_shop_settings';

    public const string FORM_SHOP_SETTINGS = 'hive_shop_settings_details';

    public const string SHOP_SETTINGS_VIEW = 'yiggle_hive.shop_settings';

    public const string NAVIGATION_SHOP_SETTINGS = 'yiggle_hive.commerce.navigation.shop_settings';

    /**
     * Last, so tabs other contexts add to the shop settings come before the activity log.
     */
    public const int SHOP_SETTINGS_ACTIVITY_TAB_ORDER = 4096;

    /**
     * The shop settings are no tab of the form.
     */
    public const string OVERVIEW_TAB_SHOP_SETTINGS = 'shop_settings';

    public const string EXTRA_PAYMENT_ROUTE = 'hive_extra_payment_refund';

    public const string HANDOVER_ROUTE = 'hive_order_handover_retry';

    private function __construct()
    {
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin;

/**
 * @internal
 */
final class InvoicingAdminKeys
{
    public const string RESOURCE_KEY_INVOICES = 'hive_invoices';

    /**
     * View only: an issued invoice never changes.
     */
    public const string SECURITY_CONTEXT = 'yiggle.hive.invoices';

    public const string LIST_KEY = 'hive_invoices_list';

    public const string LIST_VIEW = 'yiggle_hive.invoices';

    public const string INVOICE_VIEW = 'yiggle_hive.invoice';

    public const string INVOICE_VIEW_TYPE = 'yiggle_hive.invoice_view';

    public const string NAVIGATION_INVOICES = 'yiggle_hive.commerce.navigation.invoices';

    public const string LAYOUT_VIEW = 'yiggle_hive.invoice_layout';

    public const string NAVIGATION_INVOICE_LAYOUT = 'yiggle_hive.commerce.navigation.invoice_layout';

    public const string LAYOUT_VIEW_TYPE = 'yiggle_hive.invoice_layout_editor';

    private function __construct()
    {
    }
}

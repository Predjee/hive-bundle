<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin;

/**
 * @internal
 */
final class InvoicingAdminKeys
{
    public const string RESOURCE_KEY_INVOICES = 'hive_invoices';

    public const string LAYOUT_VIEW = 'yiggle_hive.invoice_layout';

    public const string NAVIGATION_INVOICE_LAYOUT = 'yiggle_hive.commerce.navigation.invoice_layout';

    public const string LAYOUT_VIEW_TYPE = 'yiggle_hive.invoice_layout_editor';

    private function __construct()
    {
    }
}

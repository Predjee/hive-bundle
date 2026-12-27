<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\Layout;

/**
 * A preview with the latest invoice was asked for while no invoice is issued; the sample is never shown in its place.
 *
 * @internal
 */
final class NoInvoiceToPreview extends \RuntimeException
{
    /**
     * Translation key, domain `admin`.
     */
    public const string MESSAGE = 'yiggle_hive.commerce.invoice_layout.editor.preview_latest_none';

    public function __construct()
    {
        parent::__construct('No invoice is issued yet, so there is no latest invoice to preview.');
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout;

use Yiggle\Hive\Invoicing\Application\Invoice\RenderedInvoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBrand;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutDefinition;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLogo;

/**
 * @internal Renders an invoice, or the sample invoice, with a given layout: as a PDF when dompdf is installed,
 *           otherwise as HTML.
 */
interface InvoiceLayoutRendererInterface
{
    public function renderWithLayout(InvoiceInterface $invoice, string $locale, InvoiceLayoutDefinition $definition, ?InvoiceLogo $logo, InvoiceBrand $brand): RenderedInvoice;
}

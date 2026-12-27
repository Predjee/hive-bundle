<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Invoice;

use Yiggle\Hive\Invoicing\Application\Layout\InvoiceLayoutRendererInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;

/**
 * Renders an invoice with the layout version it was issued with, so a later change of the layout never changes it.
 *
 * @internal
 */
final readonly class InvoiceRenderer implements InvoiceRendererInterface
{
    public function __construct(
        private InvoiceLayoutRendererInterface $layoutRenderer,
    ) {
    }

    #[\Override]
    public function render(InvoiceInterface $invoice, string $locale): RenderedInvoice
    {
        $layout = Invoice::of($invoice)->getLayoutVersion();

        return $this->layoutRenderer->renderWithLayout($invoice, $locale, $layout->definition(), $layout->logo(), $layout->brand());
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Dompdf;

use Dompdf\Dompdf;
use Dompdf\Options;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceDocument;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceRendererInterface;
use Yiggle\Hive\Invoicing\Application\Invoice\RenderedInvoice;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceLayoutRendererInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutDefinition;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLogo;
use Yiggle\Hive\Invoicing\Infrastructure\Twig\HtmlInvoiceRenderer;

/**
 * Active only when `dompdf/dompdf` is installed.
 *
 * @internal
 */
final readonly class PdfInvoiceRenderer implements InvoiceRendererInterface, InvoiceLayoutRendererInterface
{
    public function __construct(
        private HtmlInvoiceRenderer $html,
        private InvoiceDocument $document,
    ) {
    }

    public static function isAvailable(): bool
    {
        return class_exists(Dompdf::class);
    }

    #[\Override]
    public function render(InvoiceInterface $invoice, string $locale): RenderedInvoice
    {
        $layout = Invoice::of($invoice)->getLayoutVersion();

        return $this->renderWithLayout($invoice, $locale, $layout->definition(), $layout->logo());
    }

    #[\Override]
    public function renderWithLayout(InvoiceInterface $invoice, string $locale, InvoiceLayoutDefinition $definition, ?InvoiceLogo $logo): RenderedInvoice
    {
        // Customer data ends up in the HTML: no remote fetches, no embedded PHP, no files outside the font cache. The
        // logo comes inline as a data URI and the fonts ship with dompdf.
        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setChroot([sys_get_temp_dir()]);
        $options->setDefaultFont('DejaVu Sans');
        $options->setDefaultMediaType('print');

        $pdf = new Dompdf($options);
        $pdf->loadHtml($this->html->renderWithLayout($invoice, $locale, $definition, $logo)->content, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return new RenderedInvoice((string) $pdf->output(), 'application/pdf', $this->document->filename($invoice, 'pdf'));
    }
}

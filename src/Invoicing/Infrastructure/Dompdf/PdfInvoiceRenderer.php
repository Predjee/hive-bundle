<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Dompdf;

use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceDocument;
use Yiggle\Hive\Invoicing\Application\Invoice\RenderedInvoice;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceLayoutRendererInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBrand;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutDefinition;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLogo;

/**
 * Turns the rendered HTML into a PDF. Registered only when `dompdf/dompdf` is installed.
 *
 * @internal
 */
#[AsDecorator(InvoiceLayoutRendererInterface::class)]
final readonly class PdfInvoiceRenderer implements InvoiceLayoutRendererInterface
{
    public function __construct(
        #[AutowireDecorated]
        private InvoiceLayoutRendererInterface $html,
        private InvoiceDocument $document,
    ) {
    }

    #[\Override]
    public function renderWithLayout(InvoiceInterface $invoice, string $locale, InvoiceLayoutDefinition $definition, ?InvoiceLogo $logo, InvoiceBrand $brand): RenderedInvoice
    {
        // Customer data ends up in the HTML: no remote fetches, no embedded PHP, no files outside the temporary
        // directory. The logo and the brand's fonts come inline as data URIs; their metrics are cached there.
        $fontCache = sys_get_temp_dir() . '/yiggle-hive-dompdf-fonts';
        if (! is_dir($fontCache)) {
            @mkdir($fontCache, 0o775, true);
        }
        $options = new Options();
        $options->setFontCache($fontCache);
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setChroot([sys_get_temp_dir()]);
        $options->setDefaultFont('DejaVu Sans');
        $options->setDefaultMediaType('print');

        $pdf = new Dompdf($options);
        $pdf->loadHtml($this->html->renderWithLayout($invoice, $locale, $definition, $logo, $brand)->content, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return new RenderedInvoice((string) $pdf->output(), 'application/pdf', $this->document->filename($invoice, 'pdf'));
    }
}

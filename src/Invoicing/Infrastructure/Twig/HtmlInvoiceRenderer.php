<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Twig;

use Twig\Environment;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceDocument;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceRendererInterface;
use Yiggle\Hive\Invoicing\Application\Invoice\RenderedInvoice;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockInterface;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockRegistry;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceLayoutRendererInterface;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceView;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutDefinition;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLogo;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;

/**
 * Lays the blocks of a layout into the zones of `@YiggleHive/invoicing/page.html.twig`. The PDF renderer converts
 * this HTML, so the download and the preview come from the same page.
 *
 * @internal
 */
final readonly class HtmlInvoiceRenderer implements InvoiceRendererInterface, InvoiceLayoutRendererInterface
{
    public const string TEMPLATE = '@YiggleHive/invoicing/page.html.twig';

    public function __construct(
        private Environment $twig,
        private InvoiceDocument $document,
        private InvoiceBlockRegistry $blocks,
    ) {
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
        return new RenderedInvoice(
            $this->html($this->document->view($invoice, $locale, $definition->bodyMode), $definition, $logo),
            'text/html',
            $this->document->filename($invoice, 'html'),
        );
    }

    private function html(InvoiceView $invoice, InvoiceLayoutDefinition $definition, ?InvoiceLogo $logo): string
    {
        $layout = [
            'accentColor' => $definition->style->accentColor->hex,
            'font' => $definition->style->font->family(),
            'footerText' => $definition->style->footerText->in($invoice->locale, $invoice->defaultLocale),
            'logo' => $logo instanceof InvoiceLogo ? 'data:' . $logo->type . ';base64,' . base64_encode($logo->bytes) : null,
        ];

        $zones = [];
        foreach (InvoiceZone::cases() as $zone) {
            $zones[$zone->value] = [];
            foreach ($definition->placementsIn($zone) as $placement) {
                // A block no longer registered is left out; the editor shows it as missing.
                $block = $this->blocks->get($placement->block);
                if (! $block instanceof InvoiceBlockInterface) {
                    continue;
                }
                $zones[$zone->value][] = [
                    'template' => $block->template(),
                    'vars' => [
                        ...$block->context($invoice, $placement->settings),
                        'invoice' => $invoice,
                        'layout' => $layout,
                    ],
                ];
            }
        }

        return $this->twig->render(self::TEMPLATE, [
            'invoice' => $invoice,
            'layout' => $layout,
            'zones' => $zones,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Twig;

use Symfony\Component\Translation\LocaleSwitcher;
use Twig\Environment;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceDocument;
use Yiggle\Hive\Invoicing\Application\Invoice\RenderedInvoice;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockInterface;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockRegistry;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceFontFaces;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceLayoutRendererInterface;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceView;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBrand;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutDefinition;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLogo;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;

/**
 * Lays the blocks of a layout into the zones of `@YiggleHive/invoicing/page.html.twig`. The PDF renderer decorates
 * it, so the download and the preview come from the same page.
 *
 * @internal
 */
final readonly class HtmlInvoiceRenderer implements InvoiceLayoutRendererInterface
{
    public const string TEMPLATE = '@YiggleHive/invoicing/page.html.twig';

    public function __construct(
        private Environment $twig,
        private InvoiceDocument $document,
        private InvoiceBlockRegistry $blocks,
        private InvoiceFontFaces $fonts,
        private LocaleSwitcher $locales,
    ) {
    }

    #[\Override]
    public function renderWithLayout(InvoiceInterface $invoice, string $locale, InvoiceLayoutDefinition $definition, ?InvoiceLogo $logo, InvoiceBrand $brand): RenderedInvoice
    {
        return new RenderedInvoice(
            // A worker or an admin in another language renders it too; its labels follow the invoice.
            $this->locales->runWithLocale($locale, fn (): string => $this->html($this->document->view($invoice, $locale, $definition->bodyMode), $definition, $logo, $brand)),
            'text/html',
            $this->document->filename($invoice, 'html'),
        );
    }

    private function html(InvoiceView $invoice, InvoiceLayoutDefinition $definition, ?InvoiceLogo $logo, InvoiceBrand $brand): string
    {
        $layout = [
            'footerText' => $definition->style->footerText->in($invoice->locale, $invoice->defaultLocale),
            'logo' => $logo instanceof InvoiceLogo ? 'data:' . $logo->type . ';base64,' . base64_encode($logo->bytes) : null,
        ];

        return $this->twig->render(self::TEMPLATE, [
            'invoice' => $invoice,
            'layout' => $layout,
            'brand' => [
                'accent' => $brand->accent,
                'body' => $brand->body,
                'heading' => $brand->heading,
                'faces' => $this->fonts->of($brand),
            ],
            'zones' => $this->zones($invoice, $definition, $layout),
        ]);
    }

    /**
     * @param array<string, mixed> $layout
     *
     * @return array<string, list<array{template: string, vars: array<string, mixed>}>>
     */
    private function zones(InvoiceView $invoice, InvoiceLayoutDefinition $definition, array $layout): array
    {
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
                        'zone' => $zone->value,
                    ],
                ];
            }
        }

        return $zones;
    }
}

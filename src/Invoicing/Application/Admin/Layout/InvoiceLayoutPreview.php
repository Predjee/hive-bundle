<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\Layout;

use Psr\Clock\ClockInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Invoicing\Application\Invoice\RenderedInvoice;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceLayoutRendererInterface;
use Yiggle\Hive\Invoicing\Application\Layout\SampleInvoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutDefinition;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceLayoutRepositoryInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;

/**
 * Renders a layout the editor has not saved yet, with the same renderer the invoices use.
 *
 * @internal
 */
final readonly class InvoiceLayoutPreview
{
    public function __construct(
        private InvoiceLayoutRepositoryInterface $layouts,
        private InvoiceRepositoryInterface $invoices,
        private InvoiceLayoutRendererInterface $renderer,
        private InvoiceLogoSourceInterface $logos,
        private TranslatorInterface $translator,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param array<mixed> $definition
     *
     * @throws InvalidInvoiceLayout
     * @throws NoInvoiceToPreview
     */
    public function render(array $definition, InvoiceLogoChange $logo, InvoicePreviewSource $source, string $locale): RenderedInvoice
    {
        $layout = InvoiceLayoutDefinition::fromArray($definition);
        $currentLogo = $this->layouts->findDefault()?->getCurrentVersion()?->logo();

        return $this->renderer->renderWithLayout(
            $this->invoice($source, $locale),
            $locale,
            $layout,
            $logo->applyTo($currentLogo, $this->logos),
        );
    }

    /**
     * A saved version as it was saved, logo included.
     *
     * @throws NoInvoiceToPreview
     */
    public function renderVersion(InvoiceLayoutVersion $version, InvoicePreviewSource $source, string $locale): RenderedInvoice
    {
        return $this->renderer->renderWithLayout($this->invoice($source, $locale), $locale, $version->definition(), $version->logo());
    }

    private function invoice(InvoicePreviewSource $source, string $locale): InvoiceInterface
    {
        if ($source === InvoicePreviewSource::Sample) {
            return SampleInvoice::in($this->translator, $locale, $this->clock->now());
        }

        return $this->invoices->latest() ?? throw new NoInvoiceToPreview();
    }
}

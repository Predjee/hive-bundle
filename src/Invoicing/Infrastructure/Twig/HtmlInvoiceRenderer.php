<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Twig;

use Twig\Environment;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceDocument;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceRendererInterface;
use Yiggle\Hive\Invoicing\Application\Invoice\RenderedInvoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;

/**
 * From `@YiggleHive/invoicing/invoice.html.twig`, which a host overrides like any bundle template.
 *
 * @internal
 */
final readonly class HtmlInvoiceRenderer implements InvoiceRendererInterface
{
    public const string TEMPLATE = '@YiggleHive/invoicing/invoice.html.twig';

    public function __construct(
        private Environment $twig,
        private InvoiceDocument $document,
    ) {
    }

    #[\Override]
    public function render(InvoiceInterface $invoice, string $locale): RenderedInvoice
    {
        return new RenderedInvoice(
            $this->twig->render(self::TEMPLATE, [
                'invoice' => $this->document->of($invoice, $locale),
                'locale' => $locale,
            ]),
            'text/html',
            $this->document->filename($invoice, 'html'),
        );
    }
}

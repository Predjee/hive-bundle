<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice;

use Yiggle\Hive\Invoicing\Application\EInvoice\Ubl\PeppolBisUblWriter;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceDocument;
use Yiggle\Hive\Invoicing\Application\Invoice\RenderedInvoice;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceGap;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;

/**
 * The e-invoice as a file, for a business buyer whose invoice holds everything it needs, and otherwise why not.
 *
 * @internal
 */
final readonly class EInvoiceFiles
{
    public function __construct(
        private EInvoiceDocumentFactory $documents,
        private PeppolBisUblWriter $writer,
        private InvoiceDocument $invoiceDocument,
    ) {
    }

    /**
     * Null when the invoice cannot go out as an e-invoice.
     */
    public function ubl(InvoiceInterface $invoice, string $locale): ?RenderedInvoice
    {
        if ($this->gaps($invoice, $locale) !== []) {
            return null;
        }

        return new RenderedInvoice(
            $this->writer->write($this->documents->create($invoice, $locale)),
            PeppolBisUblWriter::MIME_TYPE,
            $this->invoiceDocument->filename($invoice, 'xml'),
        );
    }

    /**
     * @return list<EInvoiceGap>
     */
    public function gaps(InvoiceInterface $invoice, string $locale): array
    {
        return $this->documents->withoutCopy($invoice, $locale)->gaps();
    }
}

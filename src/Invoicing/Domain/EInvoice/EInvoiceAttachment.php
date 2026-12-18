<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

/**
 * A file that travels inside the e-invoice, such as the PDF copy.
 *
 * @api
 */
final readonly class EInvoiceAttachment
{
    public function __construct(
        public string $content,
        public string $mimeType,
        public string $filename,
        public string $description,
    ) {
    }
}

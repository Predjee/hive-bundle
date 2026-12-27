<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\View;

/**
 * What the document is, and the language it is in.
 *
 * @api
 */
final readonly class InvoiceDocumentView
{
    public function __construct(
        public string $locale,
        public string $defaultLocale,
        public string $title,
        public string $number,
        public string $date,
        public ?string $creditedNumber = null,
    ) {
    }
}

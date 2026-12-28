<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Invoice;

/**
 * @api
 */
final readonly class InvoiceLink
{
    public function __construct(
        public string $number,
        public string $url,
        public bool $isCreditNote = false,
    ) {
    }
}

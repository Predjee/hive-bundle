<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\View;

/**
 * @api
 */
final readonly class InvoiceVatRowView
{
    public function __construct(
        public string $label,
        public string $base,
        public string $amount,
    ) {
    }
}

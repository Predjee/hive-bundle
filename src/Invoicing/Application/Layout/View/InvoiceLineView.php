<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\View;

/**
 * @api
 */
final readonly class InvoiceLineView
{
    public function __construct(
        public string $label,
        public int $quantity,
        public string $unitPrice,
        public string $vatRate,
        public string $amount,
    ) {
    }
}

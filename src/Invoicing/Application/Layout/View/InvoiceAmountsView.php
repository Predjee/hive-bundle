<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\View;

/**
 * The lines and what they add up to, formatted in the invoice's language.
 *
 * @api
 */
final readonly class InvoiceAmountsView
{
    /**
     * @param list<InvoiceLineView>   $lines
     * @param list<InvoiceVatRowView> $vatRows
     */
    public function __construct(
        public array $lines,
        public string $subtotal,
        public array $vatRows,
        public string $total,
    ) {
    }
}

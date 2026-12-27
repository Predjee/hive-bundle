<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

/**
 * A later word from a channel about an e-invoice it took, by the id it gave.
 *
 * @api
 */
final readonly class EInvoiceStatusUpdate
{
    public function __construct(
        public string $messageId,
        public EInvoiceDeliveryStatus $status,
        public ?string $detail = null,
    ) {
    }
}

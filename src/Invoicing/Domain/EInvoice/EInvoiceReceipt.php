<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

/**
 * What a channel answers when it took an e-invoice: its own id for it and how far it got.
 *
 * @api
 */
final readonly class EInvoiceReceipt
{
    public function __construct(
        public string $messageId,
        public EInvoiceDeliveryStatus $status = EInvoiceDeliveryStatus::Sent,
    ) {
    }
}

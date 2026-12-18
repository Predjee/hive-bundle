<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

/**
 * Where an e-invoice stands. *Not reached* is final for the network, but the invoice mail still carries the files.
 *
 * @api
 */
enum EInvoiceDeliveryStatus: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case NotReached = 'not_reached';
    case Failed = 'failed';

    public function isFinal(): bool
    {
        return $this !== self::Queued && $this !== self::Sent;
    }
}

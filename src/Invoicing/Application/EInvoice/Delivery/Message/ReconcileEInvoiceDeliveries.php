<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\Message;

/**
 * Sent by the yiggle_hive schedule; route it to an async transport.
 *
 * @api class name is stable for messenger routing (`framework.messenger.routing`); constructing or dispatching it is internal
 */
final readonly class ReconcileEInvoiceDeliveries
{
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\Message;

/**
 * Route it to an async transport: the buyer is looked up over the network.
 *
 * @api class name is stable for messenger routing (`framework.messenger.routing`); constructing or dispatching it is internal
 */
final readonly class SendEInvoice
{
    public function __construct(
        public string $invoiceId,
    ) {
    }
}

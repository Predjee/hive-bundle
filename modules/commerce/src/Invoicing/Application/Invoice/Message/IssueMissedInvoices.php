<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Invoice\Message;

use Yiggle\Hive\Shared\Application\Queue\QueuedMessageInterface;

/**
 * Route it to an async transport.
 *
 * @api class name is stable for messenger routing (`framework.messenger.routing`); constructing or dispatching it is internal
 */
final readonly class IssueMissedInvoices implements QueuedMessageInterface
{
    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.processing.message.missed_invoices';
    }
}

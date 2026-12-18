<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Scheduler;

use Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\Message\ReconcileEInvoiceDeliveries;
use Yiggle\Hive\Shared\Application\Schedule\ScheduledTask;
use Yiggle\Hive\Shared\Application\Schedule\ScheduledTasksInterface;

/**
 * Every quarter of an hour, so an e-invoice a passing failure held up goes out soon after.
 *
 * @internal
 */
final readonly class EInvoiceDeliveryTasks implements ScheduledTasksInterface
{
    #[\Override]
    public function tasks(): array
    {
        return [new ScheduledTask('*/15 * * * *', new ReconcileEInvoiceDeliveries())];
    }
}

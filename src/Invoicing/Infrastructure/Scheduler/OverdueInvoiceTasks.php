<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Scheduler;

use Yiggle\Hive\Invoicing\Application\Overdue\Message\NoticeOverdueInvoices;
use Yiggle\Hive\Invoicing\Application\Overdue\Message\SendInvoiceReminders;
use Yiggle\Hive\Shared\Application\Schedule\ScheduledTask;
use Yiggle\Hive\Shared\Application\Schedule\ScheduledTasksInterface;

/**
 * Before the daily summary at seven; reminders after the overdue notice, so a webhook hears of it first.
 *
 * @internal
 */
final readonly class OverdueInvoiceTasks implements ScheduledTasksInterface
{
    #[\Override]
    public function tasks(): array
    {
        return [
            new ScheduledTask('0 6 * * *', new NoticeOverdueInvoices()),
            new ScheduledTask('30 6 * * *', new SendInvoiceReminders()),
        ];
    }
}

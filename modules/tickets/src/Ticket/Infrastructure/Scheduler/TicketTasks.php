<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Scheduler;

use Yiggle\Hive\Shared\Application\Schedule\ScheduledTask;
use Yiggle\Hive\Shared\Application\Schedule\ScheduledTasksInterface;
use Yiggle\Hive\Ticket\Application\Message\PlanFurtherAhead;

/**
 * @internal
 */
final readonly class TicketTasks implements ScheduledTasksInterface
{
    #[\Override]
    public function tasks(): array
    {
        return [new ScheduledTask('17 1 * * *', new PlanFurtherAhead())];
    }
}

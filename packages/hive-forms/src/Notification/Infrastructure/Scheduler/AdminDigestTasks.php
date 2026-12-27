<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Scheduler;

use Yiggle\Hive\Notification\Application\Mail\Message\SendAdminDigests;
use Yiggle\Hive\Shared\Application\Schedule\ScheduledTask;
use Yiggle\Hive\Shared\Application\Schedule\ScheduledTasksInterface;

/**
 * @internal
 */
final readonly class AdminDigestTasks implements ScheduledTasksInterface
{
    #[\Override]
    public function tasks(): array
    {
        return [new ScheduledTask('0 7 * * *', new SendAdminDigests())];
    }
}

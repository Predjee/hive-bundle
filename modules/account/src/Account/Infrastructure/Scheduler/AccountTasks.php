<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Infrastructure\Scheduler;

use Yiggle\Hive\Account\Application\Login\CleanUpKeys;
use Yiggle\Hive\Shared\Application\Schedule\ScheduledTask;
use Yiggle\Hive\Shared\Application\Schedule\ScheduledTasksInterface;

/**
 * @internal
 */
final readonly class AccountTasks implements ScheduledTasksInterface
{
    #[\Override]
    public function tasks(): array
    {
        return [new ScheduledTask('53 3 * * *', new CleanUpKeys())];
    }
}

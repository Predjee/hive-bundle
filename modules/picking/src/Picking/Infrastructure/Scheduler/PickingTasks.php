<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Infrastructure\Scheduler;

use Yiggle\Hive\Picking\Application\Cleanup\CleanUpPicking;
use Yiggle\Hive\Shared\Application\Schedule\ScheduledTask;
use Yiggle\Hive\Shared\Application\Schedule\ScheduledTasksInterface;

/**
 * @internal
 */
final readonly class PickingTasks implements ScheduledTasksInterface
{
    #[\Override]
    public function tasks(): array
    {
        return [new ScheduledTask('53 3 * * *', new CleanUpPicking())];
    }
}

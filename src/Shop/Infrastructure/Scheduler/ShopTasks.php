<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Scheduler;

use Yiggle\Hive\Shared\Application\Schedule\ScheduledTask;
use Yiggle\Hive\Shared\Application\Schedule\ScheduledTasksInterface;
use Yiggle\Hive\Shop\Application\Cleanup\CleanUpShop;
use Yiggle\Hive\Shop\Application\Sale\TurnSales;

/**
 * @internal
 */
final readonly class ShopTasks implements ScheduledTasksInterface
{
    #[\Override]
    public function tasks(): array
    {
        return [new ScheduledTask('43 3 * * *', new CleanUpShop()), new ScheduledTask('*/5 * * * *', new TurnSales())];
    }
}

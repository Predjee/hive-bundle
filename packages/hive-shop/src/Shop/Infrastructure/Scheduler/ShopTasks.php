<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Scheduler;

use Yiggle\Hive\Shared\Application\Schedule\ScheduledTask;
use Yiggle\Hive\Shared\Application\Schedule\ScheduledTasksInterface;
use Yiggle\Hive\Shop\Application\Cart\Later\RemindCarts;
use Yiggle\Hive\Shop\Application\Cleanup\CleanUpShop;
use Yiggle\Hive\Shop\Application\Review\AskForReviews;
use Yiggle\Hive\Shop\Application\Sale\TurnSales;
use Yiggle\Hive\Shop\Application\Stock\Message\TellBackInStock;

/**
 * @internal
 */
final readonly class ShopTasks implements ScheduledTasksInterface
{
    #[\Override]
    public function tasks(): array
    {
        return [
            new ScheduledTask('43 3 * * *', new CleanUpShop()),
            new ScheduledTask('*/5 * * * *', new TurnSales()),
            new ScheduledTask('17 * * * *', new TellBackInStock()),
            new ScheduledTask('37 * * * *', new RemindCarts()),
            new ScheduledTask('27 10 * * *', new AskForReviews()),
        ];
    }
}

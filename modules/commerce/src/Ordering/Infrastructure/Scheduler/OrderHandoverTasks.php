<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Infrastructure\Scheduler;

use Yiggle\Hive\Ordering\Application\Connection\ConnectedOrders;
use Yiggle\Hive\Ordering\Application\Handover\Message\TellOtherSystems;
use Yiggle\Hive\Shared\Application\Schedule\ScheduledTask;
use Yiggle\Hive\Shared\Application\Schedule\ScheduledTasksInterface;

/**
 * Every five minutes, for orders a system gave no answer about and those that were never passed on.
 *
 * @internal
 */
final readonly class OrderHandoverTasks implements ScheduledTasksInterface
{
    public function __construct(
        private ConnectedOrders $systems,
    ) {
    }

    #[\Override]
    public function tasks(): array
    {
        return $this->systems->names() === [] ? [] : [new ScheduledTask('*/5 * * * *', new TellOtherSystems())];
    }
}

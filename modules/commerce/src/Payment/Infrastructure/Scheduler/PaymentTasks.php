<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Infrastructure\Scheduler;

use Yiggle\Hive\Payment\Application\Message\FollowOpenPayments;
use Yiggle\Hive\Shared\Application\Schedule\ScheduledTask;
use Yiggle\Hive\Shared\Application\Schedule\ScheduledTasksInterface;

/**
 * @internal
 */
final readonly class PaymentTasks implements ScheduledTasksInterface
{
    #[\Override]
    public function tasks(): array
    {
        return [new ScheduledTask('*/10 * * * *', new FollowOpenPayments())];
    }
}

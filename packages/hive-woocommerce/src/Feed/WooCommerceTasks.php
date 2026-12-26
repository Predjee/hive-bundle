<?php

declare(strict_types=1);

namespace Yiggle\HiveWooCommerce\Feed;

use Yiggle\Hive\Shared\Application\Schedule\ScheduledTask;
use Yiggle\Hive\Shared\Application\Schedule\ScheduledTasksInterface;

/**
 * Every ten minutes; a webhook brings a change sooner.
 *
 * @internal
 */
final readonly class WooCommerceTasks implements ScheduledTasksInterface
{
    #[\Override]
    public function tasks(): array
    {
        return [new ScheduledTask('*/10 * * * *', new ReadWooCommerce())];
    }
}

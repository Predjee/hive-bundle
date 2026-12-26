<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Schedule;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * What runs on the clock. One schedule for every part and every bridge, so a host runs a single scheduler worker. Autoconfigured services
 * are tagged automatically.
 *
 * @api
 */
#[AutoconfigureTag]
interface ScheduledTasksInterface
{
    /**
     * @return list<ScheduledTask>
     */
    public function tasks(): array;
}

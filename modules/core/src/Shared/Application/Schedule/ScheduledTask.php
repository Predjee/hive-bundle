<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Schedule;

/**
 * @api
 */
final readonly class ScheduledTask
{
    public function __construct(
        public string $cron,
        public object $message,
    ) {
    }
}

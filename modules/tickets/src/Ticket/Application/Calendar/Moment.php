<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Calendar;

/**
 * When something is: from a moment until another, or whole days.
 *
 * @internal
 */
final readonly class Moment
{
    public function __construct(
        public \DateTimeImmutable $from,
        public \DateTimeImmutable $until,
        public bool $isAllDay = false,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

/**
 * A day on the calendar, such as `2027-07-24`, wherever and whenever it is: counting days needs no clock.
 *
 * @internal
 */
final readonly class CalendarDay
{
    private \DateTimeImmutable $day;

    public function __construct(string $day)
    {
        $this->day = new \DateTimeImmutable($day, new \DateTimeZone('UTC'));
    }

    /**
     * @return int 1 for Monday to 7 for Sunday
     */
    public function weekday(): int
    {
        return (int) $this->day->format('N');
    }

    public function next(): string
    {
        return $this->day->modify('+1 day')->format('Y-m-d');
    }

    public function daysUntil(self $other): int
    {
        return (int) $this->day->diff($other->day)->days;
    }
}

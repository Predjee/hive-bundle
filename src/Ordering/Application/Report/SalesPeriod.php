<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Report;

/**
 * Whole days in the time zone of the business, the last one included.
 *
 * @internal
 */
final readonly class SalesPeriod
{
    private const int MAX_YEARS = 10;

    /**
     * @param \DateTimeImmutable $start the first moment, in the time zone dates are stored in
     * @param \DateTimeImmutable $end   the first moment after it
     */
    private function __construct(
        public string $from,
        public string $until,
        public \DateTimeImmutable $start,
        public \DateTimeImmutable $end,
    ) {
    }

    /**
     * @param string $from  such as `2026-10-01`
     * @param string $until such as `2026-12-31`
     *
     * @throws \InvalidArgumentException
     */
    public static function between(string $from, string $until, \DateTimeZone $timeZone): self
    {
        $first = self::day($from, $timeZone);
        $last = self::day($until, $timeZone);
        if ($last < $first || $first->modify(\sprintf('+%d years', self::MAX_YEARS)) <= $last) {
            throw new \InvalidArgumentException('A period ends on or after its first day and lasts at most ten years.');
        }
        $stored = new \DateTimeZone(date_default_timezone_get());

        return new self($from, $until, $first->setTimezone($stored), $last->modify('+1 day')->setTimezone($stored));
    }

    /**
     * @throws \InvalidArgumentException
     */
    private static function day(string $day, \DateTimeZone $timeZone): \DateTimeImmutable
    {
        $read = \DateTimeImmutable::createFromFormat('!Y-m-d', $day, $timeZone);

        return $read !== false && $read->format('Y-m-d') === $day ? $read : throw new \InvalidArgumentException('A day reads as 2026-12-31.');
    }
}

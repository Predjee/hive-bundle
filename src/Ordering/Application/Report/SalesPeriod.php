<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Report;

use Yiggle\Hive\Shared\Application\Time\SiteClock;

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
    public static function between(string $from, string $until, SiteClock $clock): self
    {
        $start = $clock->startOf($from);
        $end = $clock->endOf($until);
        if ($end <= $start || $start->modify(\sprintf('+%d years', self::MAX_YEARS)) < $end) {
            throw new \InvalidArgumentException('A period ends on or after its first day and lasts at most ten years.');
        }

        return new self($from, $until, $start, $end);
    }
}

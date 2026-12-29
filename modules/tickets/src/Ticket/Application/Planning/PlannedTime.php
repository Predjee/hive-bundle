<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Planning;

use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Part;
use Yiggle\Hive\Ticket\Domain\Model\TimeRuleHours;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;

/**
 * One time as the planning wants it.
 *
 * @internal
 */
final readonly class PlannedTime
{
    /**
     * @param string $key such as `2027-07-12 10:00-12:00`, by the clock on the wall
     */
    public function __construct(
        public string $key,
        public \DateTimeImmutable $starts,
        public \DateTimeImmutable $ends,
        private TimeRuleHours $hours,
    ) {
    }

    public function slot(Occasion $occasion, ?Part $part): TimeSlot
    {
        $slot = new TimeSlot($occasion, $this->starts, $this->ends, $this->hours->getPlaces(), $part, $this->key);
        $this->offer($slot);

        return $slot;
    }

    /**
     * On one that is there already.
     */
    public function offer(TimeSlot $slot): void
    {
        $slot->offer($this->hours->getPlaces(), $this->hours->getSurchargeMinor());
        $slot->close(false);
    }
}

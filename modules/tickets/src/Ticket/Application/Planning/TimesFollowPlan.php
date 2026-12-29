<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Planning;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\Places\InUse;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Part;
use Yiggle\Hive\Ticket\Domain\Model\TimeRule;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\WeekPlan;

/**
 * Makes the times that can be chosen what the planning says, from today and as far ahead as people can choose. A time somebody has a ticket
 * for stays; it only cannot be chosen any more. One that was changed by hand stays as it is.
 *
 * @internal
 */
final readonly class TimesFollowPlan
{
    /**
     * For an event that does not say how far ahead.
     */
    private const int DAYS_AHEAD = 365;

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private PlannedDays $days,
        private InUse $inUse,
        private SiteClock $clock,
    ) {
    }

    /**
     * For the event itself and each part with times of its own.
     */
    public function all(Occasion $occasion): void
    {
        foreach ($occasion->isCalledOff() ? [] : $occasion->plannedFor() as $part) {
            $rules = $this->occasions->rules($occasion, $part);
            if ($rules !== []) {
                $this->follow($occasion, $part, $rules);
            }
        }
    }

    /**
     * @param list<TimeRule> $rules of this part, or of the event
     *
     * @return int how many times are new
     */
    public function follow(Occasion $occasion, ?Part $part, array $rules): int
    {
        $today = $this->clock->today()->format('Y-m-d');
        $plan = new WeekPlan($rules);
        $wanted = $this->days->between($plan, $today, $this->lastDay($occasion, $plan));
        $there = [];
        $left = [];
        foreach ($this->occasions->slotsFor($occasion, $part, $this->clock->startOf($today)) as $slot) {
            $time = $slot->getPlannedAs() === null ? null : $wanted[$slot->getPlannedAs()] ?? null;
            $there[(string) $slot->getPlannedAs()] = true;
            if ($time === null) {
                $left[] = $slot;
            } elseif (! $slot->isByHand()) {
                $time->offer($slot);
            }
        }
        $this->leave($occasion, $left);
        $new = array_filter(array_diff_key($wanted, $there), fn (PlannedTime $time): bool => $time->ends > $this->clock->now());
        foreach ($new as $time) {
            $this->occasions->add($time->slot($occasion, $part));
        }

        return \count($new);
    }

    /**
     * What the planning does not have any more.
     *
     * @param list<TimeSlot> $slots
     */
    private function leave(Occasion $occasion, array $slots): void
    {
        $planned = array_filter($slots, fn (TimeSlot $slot): bool => $slot->getPlannedAs() !== null && $slot->getStartsAt() > $this->clock->now());
        $inUse = $planned === [] ? [] : $this->inUse->of($occasion);
        foreach ($planned as $slot) {
            isset($inUse[$slot->getId()]) ? $slot->close() : $this->occasions->remove($slot);
        }
    }

    private function lastDay(Occasion $occasion, WeekPlan $plan): string
    {
        $last = $this->clock->today()->modify(\sprintf('+%d days', $occasion->getDaysAhead() ?? self::DAYS_AHEAD))->format('Y-m-d');

        return $occasion->getDaysAhead() === null ? max($last, (string) $plan->lastDay()) : $last;
    }
}

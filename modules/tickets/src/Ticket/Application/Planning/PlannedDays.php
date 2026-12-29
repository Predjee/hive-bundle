<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Planning;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Domain\CalendarDay;
use Yiggle\Hive\Ticket\Domain\Model\TimeRuleHours;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;
use Yiggle\Hive\Ticket\Domain\WeekPlan;

/**
 * Every time a planning gives in a period.
 *
 * @internal
 */
final readonly class PlannedDays
{
    /**
     * A year of sixteen a day.
     */
    private const int MOST = 6000;

    public function __construct(
        private SiteClock $clock,
    ) {
    }

    /**
     * @param string $first such as `2027-06-12`
     *
     * @return array<string, PlannedTime> by key
     */
    public function between(WeekPlan $plan, string $first, string $last): array
    {
        $times = [];
        for ($day = $first; $day <= $last; $day = new CalendarDay($day)->next()) {
            foreach ($plan->hoursOn($day) as $hours) {
                $times += $this->ofDay($day, $hours);
            }
            if (\count($times) > self::MOST) {
                throw OccasionNotChanged::because('too_many_times');
            }
        }

        return $times;
    }

    /**
     * @return array<string, PlannedTime>
     */
    private function ofDay(string $day, TimeRuleHours $hours): array
    {
        $first = $this->moment($day, $hours->getStarts());
        // A party goes on until the next morning.
        $last = $this->moment($hours->getEnds() > $hours->getStarts() ? $day : new CalendarDay($day)->next(), $hours->getEnds());
        $minutes = $hours->getMinutes();
        $times = [];
        for ($starts = $first; $starts < $last; $starts = $ends) {
            // One time a day is by the clock on the wall, as a day is an hour shorter or longer when the clock changes.
            $ends = $minutes === null ? $last : $starts->modify(\sprintf('+%d minutes', $minutes));
            if ($ends > $last) {
                break;
            }
            $key = $this->clock->local($starts)->format('Y-m-d H:i') . '-' . $this->clock->local($ends)->format('H:i');
            $times[$key] = new PlannedTime($key, $starts, $ends, $hours);
        }

        return $times;
    }

    private function moment(string $day, string $time): \DateTimeImmutable
    {
        return $this->clock->read($day . 'T' . $time) ?? throw OccasionNotChanged::because('times');
    }
}

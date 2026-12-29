<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

use Yiggle\Hive\Ticket\Domain\Model\TimeRule;
use Yiggle\Hive\Ticket\Domain\Model\TimeRuleHours;

/**
 * Which rule counts on a day: the shortest one that has it. `assets/admin/tickets/planning/planModel.js` shows an editor the same;
 * `tests/Fixtures/plan-cases.json` holds both to the same answers.
 *
 * @internal
 */
final readonly class WeekPlan
{
    /**
     * @var list<TimeRule> the one that comes before others first
     */
    private array $rules;

    /**
     * @param list<TimeRule> $rules of an event, or of one part of it
     */
    public function __construct(array $rules)
    {
        usort($rules, static fn (TimeRule $one, TimeRule $other): int => $one->comesBefore($other) ? -1 : 1);
        $this->rules = $rules;
    }

    /**
     * @param string $day such as `2027-07-24`
     */
    public function ruleOn(string $day): ?TimeRule
    {
        return array_find($this->rules, static fn (TimeRule $rule): bool => $rule->countsOn($day));
    }

    /**
     * @return list<TimeRuleHours>
     */
    public function hoursOn(string $day): array
    {
        return $this->ruleOn($day)?->hoursOn(new CalendarDay($day)->weekday()) ?? [];
    }

    /**
     * The last day a rule was made for, null when all of them go on.
     */
    public function lastDay(): ?string
    {
        $days = array_filter(array_map(static fn (TimeRule $rule): ?string => $rule->isUsual() ? null : $rule->getLastDay(), $this->rules));

        return $days === [] ? null : max($days);
    }
}

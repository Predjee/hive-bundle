<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Ticket;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\TimeRule;
use Yiggle\Hive\Ticket\Domain\Model\TimeRuleHours;
use Yiggle\Hive\Ticket\Domain\WeekPlan;

final class WeekPlanTest extends TestCase
{
    /**
     * @param array{day: string, rule: string, starts: list<string>} $case
     */
    #[DataProvider('cases')]
    public function testTheShortestPeriodCounts(array $case): void
    {
        $names = [];
        $rules = [];
        foreach (self::fixture()['rules'] as $row) {
            $rule = new TimeRule(new Occasion('Park'), null, $row['usual'], $row['name']);
            $rule->last($row['from'], $row['until']);
            foreach ($row['hours'] as $hours) {
                $rule->openOn($hours['weekday'], $hours['starts'], $hours['ends']);
            }
            $names[$rule->getId()] = $row['id'];
            $rules[] = $rule;
        }
        foreach ([$rules, array_reverse($rules)] as $order) {
            $plan = new WeekPlan($order);
            self::assertSame($case['rule'], $names[$plan->ruleOn($case['day'])?->getId() ?? ''] ?? null);
            self::assertSame($case['starts'], array_map(static fn (TimeRuleHours $hours): string => $hours->getStarts(), $plan->hoursOn($case['day'])));
        }
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function cases(): iterable
    {
        foreach (self::fixture()['cases'] as $case) {
            yield $case['name'] => [$case];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function fixture(): array
    {
        return json_decode((string) file_get_contents(__DIR__ . '/../../Fixtures/plan-cases.json'), true, 512, \JSON_THROW_ON_ERROR);
    }
}

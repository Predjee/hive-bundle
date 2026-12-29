<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ticket;

/**
 * Plans times as the screen does.
 */
trait PlansTimes
{
    /**
     * Times on one day or in a period, on top of what is planned already.
     *
     * @param array<string, mixed> $event
     * @param string               $day   such as `2027-06-12`
     * @param array<string, mixed> $hours `starts` and `ends`, and `minutes`, `places` and `surcharge`
     *
     * @return array<string, mixed> the planning
     */
    protected function plan(array $event, string $day, array $hours, ?string $until = null, ?string $part = null): array
    {
        $plan = self::EVENTS . '/' . $event['id'] . '/plan' . ($part === null ? '' : '?part=' . $part);

        return $this->json('PUT', $plan, [
            'rules' => [...$this->json('GET', $plan)['rules'], self::period($day, $until ?? $day, $hours)],
        ]);
    }

    /**
     * @param array<string, mixed>|null $hours the same every day, null for closed
     *
     * @return array<string, mixed>
     */
    protected static function period(string $from, string $until, ?array $hours): array
    {
        return [
            'name' => $from,
            'from' => $from,
            'until' => $until,
            'hours' => $hours === null ? [] : self::everyDay($hours),
        ];
    }

    /**
     * @param array<string, mixed> $hours
     *
     * @return list<array<string, mixed>>
     */
    protected static function everyDay(array $hours): array
    {
        return array_map(static fn (int $weekday): array => [
            'weekday' => $weekday,
            ...$hours,
        ], range(1, 7));
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;

/**
 * @internal
 */
final readonly class TimeMaker
{
    /**
     * A year of eight a day.
     */
    private const int MOST = 3000;

    private Currency $currency;

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private TicketRepositoryInterface $tickets,
        private SiteClock $clock,
        #[Autowire(param: 'yiggle_hive.currency')]
        string $currency,
    ) {
        $this->currency = Currency::of($currency);
    }

    /**
     * Moved, everybody who has a ticket for it comes at the new time. Doors hear it like any other change.
     */
    public function change(TimeSlot $slot, TimeInput $input): void
    {
        $slot->offer($input->places, $this->currency->toMinor($input->surcharge ?? 0));
        $starts = $this->clock->read($input->from) ?? $slot->getStartsAt();
        $ends = $this->clock->read($input->until) ?? $slot->getEndsAt();
        if ($starts->getTimestamp() === $slot->getStartsAt()->getTimestamp() && $ends->getTimestamp() === $slot->getEndsAt()->getTimestamp()) {
            return;
        }
        if ($starts >= $ends) {
            throw OccasionNotChanged::because('time_ends_first');
        }
        if (array_any($this->occasions->slots($slot->getOccasion(), $starts, $ends), static fn (TimeSlot $other): bool => $other !== $slot && self::keyOf($other) === self::key($starts, $ends))) {
            throw OccasionNotChanged::because('time_there');
        }
        $slot->moveTo($starts, $ends);
        $this->tickets->changedAt($slot, $this->clock->now());
    }

    /**
     * Those that are there already stay as they are, unless they are to change too.
     *
     * @return int how many are new
     */
    public function make(Occasion $occasion, TimesInput $input): int
    {
        $wanted = $this->wanted($input);
        if ($wanted === []) {
            throw OccasionNotChanged::because('no_times');
        }
        $surcharge = $this->currency->toMinor($input->surcharge ?? 0);
        $there = [];
        foreach ($this->occasions->slots($occasion, $this->clock->startOf($input->from), $this->clock->endOf($input->until)) as $slot) {
            $key = self::keyOf($slot);
            $there[$key] = true;
            if ($input->changesOthers && isset($wanted[$key])) {
                $slot->offer($input->places, $surcharge);
            }
        }
        $new = array_diff_key($wanted, $there);
        foreach ($new as [$starts, $ends]) {
            $slot = new TimeSlot($occasion, $starts, $ends, $input->places);
            $slot->offer($input->places, $surcharge);
            $this->occasions->add($slot);
        }

        return \count($new);
    }

    /**
     * @return array<string, array{\DateTimeImmutable, \DateTimeImmutable}>
     */
    private function wanted(TimesInput $input): array
    {
        if ($input->minutes < 5 || $input->starts >= $input->ends) {
            throw OccasionNotChanged::because('times');
        }
        $times = [];
        for ($day = $this->clock->local($this->clock->startOf($input->from)); $day->format('Y-m-d') <= $input->until; $day = $day->modify('+1 day')) {
            if ($input->weekdays !== [] && ! \in_array((int) $day->format('N'), $input->weekdays, true)) {
                continue;
            }
            $times += $this->ofDay($day->format('Y-m-d'), $input);
            if (\count($times) > self::MOST) {
                throw OccasionNotChanged::because('too_many_times');
            }
        }

        return $times;
    }

    /**
     * @return array<string, array{\DateTimeImmutable, \DateTimeImmutable}>
     */
    private function ofDay(string $day, TimesInput $input): array
    {
        $times = [];
        $last = $this->moment($day, $input->ends);
        if ($input->isOneADay()) {
            // By the clock on the wall, as a day is an hour shorter or longer when the clock changes.
            $starts = $this->moment($day, $input->starts);

            return [
                self::key($starts, $last) => [$starts, $last],
            ];
        }
        for ($starts = $this->moment($day, $input->starts); ($ends = $starts->modify(\sprintf('+%d minutes', $input->minutes))) <= $last; $starts = $ends) {
            $times[self::key($starts, $ends)] = [$starts, $ends];
        }

        return $times;
    }

    private function moment(string $day, string $time): \DateTimeImmutable
    {
        return $this->clock->read($day . 'T' . $time) ?? throw OccasionNotChanged::because('times');
    }

    private static function keyOf(TimeSlot $slot): string
    {
        return self::key($slot->getStartsAt(), $slot->getEndsAt());
    }

    private static function key(\DateTimeImmutable $starts, \DateTimeImmutable $ends): string
    {
        return $starts->getTimestamp() . '-' . $ends->getTimestamp();
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * @internal
 */
final readonly class TimeMaker
{
    /**
     * A year of eight a day.
     */
    private const int MOST = 3000;

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private SiteClock $clock,
    ) {
    }

    /**
     * Those that are there already stay as they are.
     *
     * @return int how many are new
     */
    public function make(Occasion $occasion, TimesInput $input): int
    {
        $wanted = $this->wanted($input);
        if ($wanted === []) {
            throw OccasionNotChanged::because('no_times');
        }
        $there = [];
        foreach ($this->occasions->slots($occasion, $this->clock->startOf($input->from), $this->clock->endOf($input->until)) as $slot) {
            $there[self::key($slot->getStartsAt(), $slot->getEndsAt())] = true;
        }
        $new = array_diff_key($wanted, $there);
        foreach ($new as [$starts, $ends]) {
            $this->occasions->add(new TimeSlot($occasion, $starts, $ends, $input->places));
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
        for ($starts = $this->moment($day, $input->starts); ($ends = $starts->modify(\sprintf('+%d minutes', $input->minutes))) <= $last; $starts = $ends) {
            $times[self::key($starts, $ends)] = [$starts, $ends];
        }

        return $times;
    }

    private function moment(string $day, string $time): \DateTimeImmutable
    {
        return $this->clock->read($day . 'T' . $time) ?? throw OccasionNotChanged::because('times');
    }

    private static function key(\DateTimeImmutable $starts, \DateTimeImmutable $ends): string
    {
        return $starts->getTimestamp() . '-' . $ends->getTimestamp();
    }
}

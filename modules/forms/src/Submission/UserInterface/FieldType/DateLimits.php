<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\FieldType;

use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Shared\Domain\WholeNumber;

/**
 * Between which days an answer has to be: fixed ones, a number of days from today, and an age. The strictest counts.
 *
 * @internal
 */
final readonly class DateLimits
{
    private const string FORMAT = 'Y-m-d';

    private const int MOST_YEARS = 150;

    private function __construct(
        public ?\DateTimeImmutable $first,
        public ?\DateTimeImmutable $last,
        public ?int $minAge,
        public ?int $maxAge,
        private \DateTimeImmutable $today,
    ) {
    }

    public static function of(FieldConfig $settings, \DateTimeImmutable $today): self
    {
        $first = array_filter([self::day($settings->string('min')), self::fromToday($settings->get('minDays'), $today)]);
        $last = array_filter([self::day($settings->string('max')), self::fromToday($settings->get('maxDays'), $today)]);

        return new self(
            $first === [] ? null : max($first),
            $last === [] ? null : min($last),
            self::years($settings->get('minAge')),
            self::years($settings->get('maxAge')),
            $today,
        );
    }

    /**
     * Who is born after this day is too young.
     */
    public function lastBirthday(): ?\DateTimeImmutable
    {
        return $this->minAge === null ? null : $this->today->modify(\sprintf('-%d years', $this->minAge));
    }

    /**
     * Who is born before this day is too old.
     */
    public function firstBirthday(): ?\DateTimeImmutable
    {
        return $this->maxAge === null ? null : $this->today->modify(\sprintf('-%d years', $this->maxAge + 1))->modify('+1 day');
    }

    /**
     * @return array<string, string> for the calendar of the browser
     */
    public function attributes(): array
    {
        $first = array_filter([$this->first, $this->firstBirthday()]);
        $last = array_filter([$this->last, $this->lastBirthday()]);

        return array_filter([
            'min' => $first === [] ? null : max($first)->format(self::FORMAT),
            'max' => $last === [] ? null : min($last)->format(self::FORMAT),
        ], \is_string(...));
    }

    private static function day(string $typed): ?\DateTimeImmutable
    {
        $day = \DateTimeImmutable::createFromFormat('!' . self::FORMAT, $typed);

        return $day !== false && $day->format(self::FORMAT) === $typed ? $day : null;
    }

    private static function fromToday(mixed $days, \DateTimeImmutable $today): ?\DateTimeImmutable
    {
        $days = WholeNumber::of($days);

        return $days !== null && abs($days) <= self::MOST_YEARS * 365 ? $today->modify(\sprintf('%+d days', $days)) : null;
    }

    private static function years(mixed $value): ?int
    {
        $years = WholeNumber::of($value);

        return $years !== null && $years >= 0 && $years <= self::MOST_YEARS ? $years : null;
    }
}

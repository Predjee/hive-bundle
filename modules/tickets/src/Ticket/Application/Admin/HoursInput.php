<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Yiggle\Hive\Shared\Domain\WholeNumber;

/**
 * One day of the week as the planning screen sends it.
 *
 * @internal
 */
final readonly class HoursInput
{
    private const string TIME = '/^([01]\d|2[0-3]):[0-5]\d$/';

    private const int SHORTEST = 5;

    private function __construct(
        public int $weekday,
        public string $starts,
        public string $ends,
        public ?int $minutes,
        public ?int $places,
        public mixed $surcharge,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function of(array $data): self
    {
        return new self(
            WholeNumber::of($data['weekday'] ?? null) ?? 0,
            OccasionInput::text($data, 'starts'),
            OccasionInput::text($data, 'ends'),
            WholeNumber::of($data['minutes'] ?? null),
            WholeNumber::of($data['places'] ?? null),
            $data['surcharge'] ?? null,
        );
    }

    public function isRight(): bool
    {
        return $this->weekday >= 1 && $this->weekday <= 7 && $this->starts !== $this->ends && ($this->minutes === null || $this->minutes >= self::SHORTEST)
            && array_all([$this->starts, $this->ends], static fn (string $time): bool => preg_match(self::TIME, $time) === 1);
    }
}

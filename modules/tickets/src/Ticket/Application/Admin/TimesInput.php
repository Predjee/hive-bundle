<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Yiggle\Hive\Shared\Domain\WholeNumber;

/**
 * @internal
 */
final readonly class TimesInput
{
    public string $from;

    public string $until;

    /**
     * @var list<int> 1 for Monday to 7 for Sunday
     */
    public array $weekdays;

    public string $starts;

    public string $ends;

    public int $minutes;

    public ?int $places;

    public mixed $surcharge;

    /**
     * Those that are there already get these places and this surcharge too.
     */
    public bool $changesOthers;

    /**
     * @param array<mixed> $data
     */
    private function __construct(array $data)
    {
        $from = OccasionInput::text($data, 'from');
        $this->from = $from;
        $this->until = OccasionInput::text($data, 'until') ?: $from;
        $this->weekdays = array_values(array_filter(array_map(WholeNumber::of(...), \is_array($data['weekdays'] ?? null) ? $data['weekdays'] : []), static fn (?int $day): bool => $day !== null));
        $this->starts = OccasionInput::text($data, 'starts');
        $this->ends = OccasionInput::text($data, 'ends');
        $this->minutes = WholeNumber::of($data['minutes'] ?? null) ?? 0;
        $this->places = WholeNumber::of($data['places'] ?? null);
        $this->surcharge = $data['surcharge'] ?? null;
        $this->changesOthers = ($data['changesOthers'] ?? false) === true;
    }

    /**
     * As long as from the first moment to the last.
     */
    public function isOneADay(): bool
    {
        return self::minuteOf($this->ends) - self::minuteOf($this->starts) === $this->minutes;
    }

    /**
     * @param string $time such as `18:30`
     */
    private static function minuteOf(string $time): int
    {
        [$hour, $minute] = [...explode(':', $time), '0'];

        return 60 * (int) $hour + (int) $minute;
    }

    /**
     * @param array<mixed> $data
     */
    public static function of(array $data): self
    {
        return new self($data);
    }
}

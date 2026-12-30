<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Yiggle\Hive\Shared\Domain\WholeNumber;
use Yiggle\Hive\Ticket\Domain\Leaving;

/**
 * @internal
 */
final readonly class PartInput
{
    public string $id;

    /**
     * The part of the event this one is a copy of, empty when it is new.
     */
    public string $copyOf;

    public string $name;

    public ?string $from;

    public ?string $until;

    public bool $atChosenTime;

    public bool $ownTimes;

    public int $minutesEarly;

    public ?int $goal;

    public Leaving $leaving;

    /**
     * @param array<mixed> $data
     */
    private function __construct(array $data)
    {
        $this->id = OccasionInput::text($data, 'id');
        $this->copyOf = OccasionInput::text($data, 'copyOf');
        $this->name = OccasionInput::text($data, 'name');
        $this->from = OccasionInput::text($data, 'from') ?: null;
        $this->until = OccasionInput::text($data, 'until') ?: null;
        $this->atChosenTime = ($data['atChosenTime'] ?? false) === true;
        $this->ownTimes = ($data['ownTimes'] ?? false) === true;
        $this->minutesEarly = WholeNumber::of($data['minutesEarly'] ?? null) ?? 0;
        $this->goal = WholeNumber::of($data['goal'] ?? null);
        $this->leaving = Leaving::tryFrom(OccasionInput::text($data, 'leaving')) ?? Leaving::Free;
    }

    /**
     * @param array<mixed> $data
     */
    public static function of(array $data): self
    {
        return new self($data);
    }
}

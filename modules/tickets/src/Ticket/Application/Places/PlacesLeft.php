<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Places;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Domain\Repository\ReservationRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;

/**
 * How many places kinds and times have left: without what is sold on the site, what somebody is paying for now and what was sold at the door.
 *
 * @internal
 */
final readonly class PlacesLeft
{
    public function __construct(
        private ReservationRepositoryInterface $reservations,
        private TicketRepositoryInterface $tickets,
        private CrowdLimit $crowd,
        private SiteClock $clock,
    ) {
    }

    /**
     * @return array<string, int|null> by id, null without a limit
     */
    public function ofKinds(Occasion $occasion): array
    {
        return $this->left($occasion, array_map(static fn (Kind $kind): array => [$kind->getId(), $kind->getPlaces()], $occasion->getKinds()));
    }

    /**
     * @param list<TimeSlot>     $slots
     * @param array<string, int> $without who leaves which time when they get another
     *
     * @return array<string, int|null>
     */
    public function ofTimes(Occasion $occasion, array $slots, array $without = []): array
    {
        $left = $this->left($occasion, array_map(static fn (TimeSlot $slot): array => [$slot->getId(), $slot->getPlaces()], $slots));
        if (! $occasion->limitsCrowds()) {
            return $left;
        }
        foreach ($this->crowd->left($slots, self::less($this->taken($occasion), $without)) as $id => $inside) {
            $left[$id] = min($left[$id] ?? $inside, $inside);
        }

        return $left;
    }

    /**
     * How many have each kind and time.
     *
     * @return array<string, int>
     */
    public function taken(Occasion $occasion): array
    {
        $taken = $this->tickets->soldAtTheDoor($occasion);
        foreach ($this->reservations->takenByItem(TicketPlaces::PREFIX, $this->clock->now()) as $reference => $units) {
            $id = substr($reference, \strlen(TicketPlaces::PREFIX));
            $taken[$id] = ($taken[$id] ?? 0) + $units;
        }

        return $taken;
    }

    /**
     * While it is locked, so what others did a moment ago counts.
     *
     * @param string             $exceptSubmissionUuid what it holds is theirs, empty for a sale at the door
     * @param array<string, int> $without              who leaves which time when they get this one
     */
    public function now(Kind|TimeSlot $record, string $exceptSubmissionUuid = '', array $without = []): ?int
    {
        if (self::isOff($record)) {
            return 0;
        }
        $id = $record->getId();
        $own = fn (): int => $this->reservations->takenOf(TicketPlaces::reference($id), $exceptSubmissionUuid, $this->clock->now());
        if ($record instanceof TimeSlot && $record->getRoom()->getMostInside() !== null) {
            $taken = $this->nowNear($record);
            $taken[$id] = ($taken[$id] ?? 0) + $own();
            $fits = $this->crowd->left([$record], self::less($taken, $without))[$id];

            return $record->getPlaces() === null ? $fits : min($fits, max(0, $record->getPlaces() - $taken[$id]));
        }

        return $record->getPlaces() === null ? null : max(0, $record->getPlaces() - $own() - ($this->tickets->soldAtTheDoor($record->getOccasion())[$id] ?? 0));
    }

    /**
     * Who comes at the times that run through this one, and who bought a ticket for this one at the door.
     *
     * @return array<string, int> by time
     */
    private function nowNear(TimeSlot $record): array
    {
        $ids = array_map(static fn (TimeSlot $slot): string => $slot->getId(), $this->crowd->near([$record]));
        $taken = $this->tickets->soldAtTheDoorNow($ids);
        $others = array_values(array_diff($ids, [$record->getId()]));
        foreach ($this->reservations->takenOfAll(array_map(TicketPlaces::reference(...), $others), $this->clock->now()) as $reference => $units) {
            $id = substr($reference, \strlen(TicketPlaces::PREFIX));
            $taken[$id] = ($taken[$id] ?? 0) + $units;
        }

        return $taken;
    }

    /**
     * @param array<string, int> $taken
     * @param array<string, int> $without
     *
     * @return array<string, int>
     */
    private static function less(array $taken, array $without): array
    {
        foreach ($without as $id => $people) {
            $taken[$id] = max(0, ($taken[$id] ?? 0) - $people);
        }

        return $taken;
    }

    private static function isOff(Kind|TimeSlot $record): bool
    {
        return $record->getOccasion()->isCalledOff() || ($record instanceof TimeSlot && $record->isCalledOff());
    }

    /**
     * Without what somebody is paying for now, for who counts that by themselves.
     */
    public function unsold(Kind $kind): ?int
    {
        $left = $this->ofKinds($kind->getOccasion())[$kind->getId()];
        $reference = TicketPlaces::reference($kind->getId())->value;

        return $left === null ? null : $left + ($this->reservations->waitingByItem($reference, $this->clock->now())[$reference] ?? 0);
    }

    /**
     * @param list<array{string, int|null}> $limits
     *
     * @return array<string, int|null>
     */
    private function left(Occasion $occasion, array $limits): array
    {
        $isLimited = array_any($limits, static fn (array $limit): bool => $limit[1] !== null);
        $taken = $isLimited ? $this->taken($occasion) : [];

        return array_combine(array_column($limits, 0), array_map(static fn (array $limit): ?int => $limit[1] === null ? null : max(0, $limit[1] - ($taken[$limit[0]] ?? 0)), $limits));
    }
}

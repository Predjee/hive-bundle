<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Part;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TicketEntry;

/**
 * Whether a ticket opens a part at a moment. The door in the browser judges the same way, see {@see Turns}.
 *
 * @internal
 */
final readonly class Judgement
{
    /**
     * @param string|null      $turn  which of its times this is, null when it does not let them in
     * @param TicketEntry|null $entry of today, when they go out or come back
     */
    private function __construct(
        public Admission $admission,
        public ?string $turn = null,
        public ?TicketEntry $entry = null,
    ) {
    }

    public static function of(Ticket $ticket, Part $part, Visit $visit): self
    {
        $away = $part->getLeaving() === Leaving::Return && $ticket->getState() === TicketState::Valid ? self::today($ticket, $part, $visit->day, true) : null;
        if ($away !== null) {
            return new self(Admission::Welcome, entry: $away);
        }
        $rights = self::rights($ticket, $part, $visit->at);
        $turns = Turns::of($rights);
        $turn = $turns->next($visit, self::used($ticket, $part));
        $admission = self::refusal($ticket, $part, $visit->at, $rights !== []) ?? match (true) {
            $turns->isEndless() && self::isStillIn($ticket, $part, $visit->day) => Admission::AlreadyIn,
            $turn !== null => Admission::Welcome,
            $turns->isOne() => Admission::AlreadyIn,
            default => Admission::UsedUp,
        };
        if ($admission->mayBeOverruled() && $visit->anyway) {
            return new self(Admission::Welcome, 'anyway ' . $visit->id);
        }

        return new self($admission, $admission === Admission::Welcome ? $turn : null);
    }

    /**
     * Whatever the ticket says: who is in has to get out.
     */
    public static function ofWhoGoes(Ticket $ticket, Part $part, Visit $visit): self
    {
        $inside = self::today($ticket, $part, $visit->day, false);

        // Without that entry nobody scanned them when they came.
        return $inside === null && ! $visit->anyway ? new self(Admission::NotIn) : new self(Admission::Goodbye, 'anyway ' . $visit->id, $inside);
    }

    /**
     * The one that is there, else a new one when they may come in.
     */
    public function entryOf(Ticket $ticket, Part $part, Visit $visit): ?TicketEntry
    {
        return $this->entry ?? ($this->turn === null ? null : new TicketEntry($ticket, $part, $visit, $this->turn));
    }

    /**
     * The first of that day that went out, or that did not.
     */
    private static function today(Ticket $ticket, Part $part, string $day, bool $left): ?TicketEntry
    {
        return array_find($ticket->getEntries(), static fn (TicketEntry $entry): bool => $entry->isAt($part, $day) && ($entry->getLeftAt() !== null) === $left);
    }

    private static function refusal(Ticket $ticket, Part $part, \DateTimeImmutable $at, bool $isValid): ?Admission
    {
        $moment = $part->admissionAt($at, $ticket->slotAt($part));

        return match (true) {
            $ticket->getState() === TicketState::Cancelled => Admission::Cancelled,
            $ticket->getState() === TicketState::Blocked => Admission::Blocked,
            ! array_any($ticket->getKinds(), static fn (Kind $kind): bool => $kind->accessTo($part) !== null) => Admission::NotIncluded,
            ! $isValid => Admission::TooLate,
            $moment !== Admission::Welcome => $moment,
            default => null,
        };
    }

    /**
     * Where it is looked at who goes, a pass for as often as they like does not bring in a second one.
     */
    private static function isStillIn(Ticket $ticket, Part $part, string $day): bool
    {
        return $part->getLeaving() !== Leaving::Free && (self::today($ticket, $part, $day, false) !== null || ($part->getLeaving() === Leaving::Finish && self::today($ticket, $part, $day, true) !== null));
    }

    /**
     * Of the kinds that are still valid.
     *
     * @return list<array{times: int|null, per: Period}>
     */
    private static function rights(Ticket $ticket, Part $part, \DateTimeImmutable $at): array
    {
        $rights = [];
        foreach ($ticket->getKinds() as $kind) {
            $access = $kind->isOverAt($at, $ticket->getMadeAt()) ? null : $kind->accessTo($part);
            if ($access !== null) {
                $rights[] = [
                    'times' => $access->getTimes(),
                    'per' => $access->getPer(),
                ];
            }
        }

        return $rights;
    }

    /**
     * @return list<string>
     */
    private static function used(Ticket $ticket, Part $part): array
    {
        return array_values(array_map(static fn (TicketEntry $entry): string => $entry->getTurn(), array_filter($ticket->getEntries(), static fn (TicketEntry $entry): bool => $entry->getPart() === $part)));
    }
}

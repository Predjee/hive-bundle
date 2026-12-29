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
     * @param string|null $turn which of its times this is, null when it does not let them in
     */
    private function __construct(
        public Admission $admission,
        public ?string $turn,
    ) {
    }

    public static function of(Ticket $ticket, Part $part, Visit $visit): self
    {
        $rights = self::rights($ticket, $part, $visit->at);
        $turns = Turns::of($rights);
        $turn = $turns->next($visit, self::used($ticket, $part));
        $admission = self::refusal($ticket, $part, $visit->at, $rights !== []) ?? match (true) {
            $turn !== null => Admission::Welcome,
            $turns->isOne() => Admission::AlreadyIn,
            default => Admission::UsedUp,
        };
        if ($admission->mayBeOverruled() && $visit->anyway) {
            return new self(Admission::Welcome, 'anyway ' . $visit->id);
        }

        return new self($admission, $admission === Admission::Welcome ? $turn : null);
    }

    private static function refusal(Ticket $ticket, Part $part, \DateTimeImmutable $at, bool $isValid): ?Admission
    {
        $moment = $part->admissionAt($at, $ticket->getSlot());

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

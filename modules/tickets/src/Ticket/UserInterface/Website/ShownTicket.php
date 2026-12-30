<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Website;

use Yiggle\Hive\Ticket\Application\Calendar\Moment;
use Yiggle\Hive\Ticket\Application\Calendar\TicketMoments;
use Yiggle\Hive\Ticket\Application\Offer\TimeTexts;
use Yiggle\Hive\Ticket\Application\TicketPicture;
use Yiggle\Hive\Ticket\Application\Times\OtherTime;
use Yiggle\Hive\Ticket\Domain\Model\Access;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Part;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TicketEntry;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;

/**
 * A ticket as its page shows it.
 *
 * @internal
 */
final readonly class ShownTicket
{
    public function __construct(
        private TicketPicture $picture,
        private TimeTexts $times,
        private OtherTime $other,
        private TicketMoments $moments,
        private Stamps $stamps,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function of(Ticket $ticket, string $locale, ?AskedTimes $asked = null): array
    {
        $moment = $this->moments->of($ticket);

        return [
            'event' => $ticket->getOccasion()->getTitle(),
            'dayText' => $moment === null ? null : $this->moments->days($moment, $locale),
            'hours' => $moment === null ? null : $this->moments->hours($moment, $locale),
            'place' => $ticket->getOccasion()->getPlace(),
            'stamps' => $this->stamps->of($ticket, $moment, $locale),
            'name' => $ticket->getHolder(),
            'kind' => $ticket->getLabel(),
            'code' => $ticket->getCode(),
            'state' => $ticket->getState()->value,
            'time' => $ticket->getSlot() === null ? null : $this->times->full($ticket->getSlot(), $locale),
            'opens' => $this->opens($ticket, $locale),
            'changes' => $this->changes($ticket, $locale, $asked),
            'days' => TicketEntry::days($ticket->getEntries()),
            'picture' => $this->picture->svg($ticket->getCode()),
        ];
    }

    /**
     * The time of the event, and that of each part with its own.
     *
     * @return list<array<string, mixed>>
     */
    private function changes(Ticket $ticket, string $locale, ?AskedTimes $asked): array
    {
        $parts = [
            null,
            ...array_map(static fn (TimeSlot $slot): ?Part => $slot->getPart(), $ticket->getPartSlots()),
        ];

        return array_values(array_filter(array_map(fn (?Part $part): ?array => $this->other->isOpen($ticket, $part) ? $this->change($ticket, $part, $locale, $asked) : null, $parts)));
    }

    /**
     * Once for those who come together, with the first of them.
     *
     * @return array{ticket: string, part: string|null, name: string|null, asksDay: bool, people: int, day: string, times: array<string, string>|null}|null `times` by id, null before somebody chose a day
     */
    private function change(Ticket $ticket, ?Part $part, string $locale, ?AskedTimes $asked): ?array
    {
        $together = $this->other->together($ticket, $part);
        $isAsked = $asked?->ticket === $ticket && $asked->part === $part;
        if (array_any($together, static fn (Ticket $other): bool => $other->getPlace() < $ticket->getPlace())) {
            return null;
        }
        $times = null;
        foreach ($isAsked ? $asked->times : [] as $slot) {
            $times[$slot->getId()] = $this->times->time($slot, $locale);
        }

        return [
            'ticket' => $ticket->getId(),
            'part' => $part?->getId(),
            'name' => $part?->getName(),
            // To a part they go on the day they come.
            'asksDay' => $part === null || $ticket->getSlot() === null,
            'people' => \count($together),
            'day' => $isAsked ? $asked->day : '',
            'times' => $isAsked ? $times ?? [] : null,
        ];
    }

    /**
     * @return list<array{part: string|null, time: string|null, times: int|null, per: string, from: \DateTimeImmutable|null, until: \DateTimeImmutable|null, open: string|null}> the part without a name when there is one
     */
    private function opens(Ticket $ticket, string $locale): array
    {
        $isOne = \count($ticket->getOccasion()->getParts()) === 1;
        $access = array_merge(...array_map(static fn (Kind $kind): array => $kind->getAccess(), $ticket->getKinds()));

        return array_values(array_map(fn (Access $one): array => [
            'part' => $isOne ? null : $one->getPart()->getName(),
            'time' => $this->partTime($ticket, $one->getPart(), $locale),
            'times' => $one->getTimes(),
            'per' => $one->getPer()->value,
            'from' => $one->getPart()->getFrom(),
            'until' => $one->getPart()->getUntil(),
            'open' => $one->getPart()->getFrom() === null || $one->getPart()->getUntil() === null ? null : $this->moments->short(new Moment($one->getPart()->getFrom(), $one->getPart()->getUntil()), $locale),
        ], $access));
    }

    /**
     * Without the day when the ticket says that already.
     */
    private function partTime(Ticket $ticket, Part $part, string $locale): ?string
    {
        $slot = $part->hasOwnTimes() ? $ticket->slotAt($part) : null;

        return match (true) {
            $slot === null => null,
            $ticket->getSlot() !== null && $this->times->dayOf($slot) === $this->times->dayOf($ticket->getSlot()) => $this->times->time($slot, $locale),
            default => $this->times->full($slot, $locale),
        };
    }
}

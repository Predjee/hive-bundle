<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Times;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Application\Availability\ItemUnavailable;
use Yiggle\Hive\Ticket\Application\Offer\OpenTimes;
use Yiggle\Hive\Ticket\Application\Offer\TimeTexts;
use Yiggle\Hive\Ticket\Application\Places\PlacesLeft;
use Yiggle\Hive\Ticket\Application\Places\TicketPlaces;
use Yiggle\Hive\Ticket\Domain\Model\Part;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TicketEntry;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\TicketState;

/**
 * Lets somebody with a ticket come at another time than they chose.
 *
 * @internal
 */
final readonly class OtherTime
{
    public function __construct(
        private TicketRepositoryInterface $tickets,
        private OpenTimes $times,
        private PlacesLeft $left,
        private TicketPlaces $places,
        private TimeTexts $texts,
        private SiteClock $clock,
    ) {
    }

    /**
     * Those of one registration or sale that come at the same time as this one, and were not used.
     *
     * @param Part|null $part with times of its own, null for the time of the event
     *
     * @return non-empty-list<Ticket> with this one first
     */
    public function together(Ticket $ticket, ?Part $part = null): array
    {
        $all = $ticket->getSubmission() !== null ? $this->tickets->ofSubmission($ticket->getSubmission()->getUuid()) : $this->tickets->ofSale($ticket->getSale()?->getId() ?? '');

        return [
            $ticket,
            ...array_values(array_filter($all, static fn (Ticket $other): bool => $other !== $ticket && self::slotOf($other, $part) === self::slotOf($ticket, $part) && self::isUnused($other, $part))),
        ];
    }

    /**
     * Whether whoever has it can do it without asking: the event lets them, it is early enough and it was not used.
     */
    public function isOpen(Ticket $ticket, ?Part $part = null): bool
    {
        $hours = $ticket->getOccasion()->getChangeHours();
        $slot = self::slotOf($ticket, $part);

        return $hours !== null && $slot !== null && self::isUnused($ticket, $part) && $this->clock->now() < $slot->getStartsAt()->modify(\sprintf('-%d hours', $hours));
    }

    /**
     * Times with room for all of them. Those of a part on the day they come.
     *
     * @param bool        $samePrice only those that cost as much
     * @param string|null $day       such as `2027-06-12`
     *
     * @return list<TimeSlot>
     */
    public function choices(Ticket $ticket, int $people, bool $samePrice, ?string $day = null, ?Part $part = null): array
    {
        $now = self::slotOf($ticket, $part);
        $slots = $this->times->of($ticket->getOccasion(), $part === null || $ticket->getSlot() === null ? $day : $this->texts->dayOf($ticket->getSlot()), $part);
        $left = $this->left->ofTimes($ticket->getOccasion(), $slots, $now === null ? [] : [
            $now->getId() => $people,
        ]);

        return array_values(array_filter($slots, static fn (TimeSlot $slot): bool => $slot !== $now
            && ($left[$slot->getId()] === null || $left[$slot->getId()] >= $people)
            && (! $samePrice || $slot->getSurchargeMinor() === $now?->getSurchargeMinor())));
    }

    /**
     * On another day they come at the same hour to the parts with times of their own.
     *
     * @param non-empty-list<Ticket> $tickets that come at the same time, of one registration or sale
     */
    public function change(array $tickets, TimeSlot $slot): void
    {
        $part = $slot->getPart();
        $from = self::slotOf($tickets[0], $part);
        if ($from === null || $slot->getOccasion() !== $tickets[0]->getOccasion() || $slot->isCalledOff() || $slot->isClosed()) {
            throw OccasionNotChanged::because('no_times');
        }
        $this->tickets->change($tickets[0], function () use ($tickets, $part, $from, $slot): void {
            if (! array_all($tickets, static fn (Ticket $ticket): bool => self::isUnused($ticket, $part))) {
                throw OccasionNotChanged::because('time_used');
            }
            $parts = $part === null ? $this->partsThatMove($tickets, $from, $slot) : [];
            $this->move($tickets, $from, $slot);
            foreach ($parts as [$those, $old, $new]) {
                $this->move($those, $old, $new);
            }
        });
    }

    /**
     * @param non-empty-list<Ticket> $tickets
     */
    private function move(array $tickets, TimeSlot $from, TimeSlot $to): void
    {
        $this->makeRoom($tickets, $from, $to);
        foreach ($tickets as $ticket) {
            $ticket->comeAt($to, $this->clock->now());
        }
    }

    /**
     * @param non-empty-list<Ticket> $tickets
     *
     * @return array<string, array{non-empty-list<Ticket>, TimeSlot, TimeSlot}> who, from when to when
     */
    private function partsThatMove(array $tickets, TimeSlot $from, TimeSlot $to): array
    {
        $day = $this->texts->dayOf($to);
        $moves = [];
        foreach ($day === $this->texts->dayOf($from) ? [] : $tickets as $ticket) {
            foreach ($ticket->getPartSlots() as $old) {
                [$those, , $new] = $moves[$old->getId()] ?? [[], $old, $this->sameHour($old, $day)];
                $moves[$old->getId()] = [[...$those, $ticket], $old, $new];
            }
        }

        return $moves;
    }

    private function sameHour(TimeSlot $slot, string $day): TimeSlot
    {
        $hour = $this->clock->local($slot->getStartsAt())->format('H:i');

        return array_find($this->times->of($slot->getOccasion(), $day, $slot->getPart()), fn (TimeSlot $other): bool => $this->clock->local($other->getStartsAt())->format('H:i') === $hour)
            ?? throw OccasionNotChanged::because('part_time_gone', (string) $slot->getPart()?->getName());
    }

    /**
     * @param non-empty-list<Ticket> $tickets
     */
    private function makeRoom(array $tickets, TimeSlot $from, TimeSlot $to): void
    {
        $submission = $tickets[0]->getSubmission();
        try {
            // Those of the door take their place by themselves.
            $left = $submission === null ? $this->places->leftFor($from, $to, \count($tickets)) : null;
            $submission === null ? null : $this->places->move($submission, $from, $to, \count($tickets));
        } catch (ItemUnavailable $full) {
            $left = $full->left;
        }
        if ($left !== null && $left < \count($tickets)) {
            throw OccasionNotChanged::because($left === 0 ? 'sold_out' : 'too_few_left', (string) $left);
        }
    }

    private static function slotOf(Ticket $ticket, ?Part $part): ?TimeSlot
    {
        return $part === null ? $ticket->getSlot() : $ticket->slotAt($part);
    }

    private static function isUnused(Ticket $ticket, ?Part $part): bool
    {
        return $ticket->getState() === TicketState::Valid && ! array_any($ticket->getEntries(), static fn (TicketEntry $entry): bool => $part === null || $entry->getPart() === $part);
    }
}

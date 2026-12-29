<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Times;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Application\Availability\ItemUnavailable;
use Yiggle\Hive\Ticket\Application\Offer\OpenTimes;
use Yiggle\Hive\Ticket\Application\Places\PlacesLeft;
use Yiggle\Hive\Ticket\Application\Places\TicketPlaces;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;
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
        private OccasionRepositoryInterface $occasions,
        private TicketRepositoryInterface $tickets,
        private OpenTimes $times,
        private PlacesLeft $left,
        private TicketPlaces $places,
        private SiteClock $clock,
    ) {
    }

    /**
     * Those of one registration or sale that come at the same time as this one, and were not used.
     *
     * @return non-empty-list<Ticket> with this one first
     */
    public function together(Ticket $ticket): array
    {
        $all = $ticket->getSubmission() !== null ? $this->tickets->ofSubmission($ticket->getSubmission()->getUuid()) : $this->tickets->ofSale($ticket->getSale()?->getId() ?? '');

        return [$ticket, ...array_values(array_filter($all, static fn (Ticket $other): bool => $other !== $ticket && $other->getSlot() === $ticket->getSlot() && self::isUnused($other)))];
    }

    /**
     * Whether whoever has it can do it without asking: the event lets them, it is early enough and it was not used.
     */
    public function isOpen(Ticket $ticket): bool
    {
        $hours = $ticket->getOccasion()->getChangeHours();
        $slot = $ticket->getSlot();

        return $hours !== null && $slot !== null && self::isUnused($ticket) && $this->clock->now() < $slot->getStartsAt()->modify(\sprintf('-%d hours', $hours));
    }

    /**
     * Times with room for all of them.
     *
     * @param bool        $samePrice only those that cost as much
     * @param string|null $day       such as `2027-06-12`
     *
     * @return list<TimeSlot>
     */
    public function choices(Ticket $ticket, int $people, bool $samePrice, ?string $day = null): array
    {
        $slots = $this->times->of($ticket->getOccasion(), $day);
        $left = $this->left->ofTimes($ticket->getOccasion(), $slots);

        return array_values(array_filter($slots, static fn (TimeSlot $slot): bool => $slot !== $ticket->getSlot()
            && ($left[$slot->getId()] === null || $left[$slot->getId()] >= $people)
            && (! $samePrice || $slot->getSurchargeMinor() === $ticket->getSlot()?->getSurchargeMinor())));
    }

    /**
     * @param non-empty-list<Ticket> $tickets that come at the same time, of one registration or sale
     */
    public function change(array $tickets, string $slotId): TimeSlot
    {
        $slot = $this->occasions->slot($slotId);
        $from = $tickets[0]->getSlot();
        if ($slot === null || $from === null || $slot->getOccasion() !== $tickets[0]->getOccasion() || $slot->isCalledOff()) {
            throw OccasionNotChanged::because('no_times');
        }
        $this->tickets->change($tickets[0], function () use ($tickets, $from, $slot): void {
            if (! array_all($tickets, self::isUnused(...))) {
                throw OccasionNotChanged::because('time_used');
            }
            $this->makeRoom($tickets, $from, $slot);
            foreach ($tickets as $ticket) {
                $ticket->comeAt($slot, $this->clock->now());
            }
        });

        return $slot;
    }

    /**
     * @param non-empty-list<Ticket> $tickets
     */
    private function makeRoom(array $tickets, TimeSlot $from, TimeSlot $to): void
    {
        $submission = $tickets[0]->getSubmission();
        try {
            // Those of the door take their place by themselves.
            $left = $submission === null ? $this->left->now($to) : null;
            $submission === null ? null : $this->places->move($submission, $from, $to, \count($tickets));
        } catch (ItemUnavailable $full) {
            $left = $full->left;
        }
        if ($left !== null && $left < \count($tickets)) {
            throw OccasionNotChanged::because($left === 0 ? 'sold_out' : 'too_few_left', (string) $left);
        }
    }

    private static function isUnused(Ticket $ticket): bool
    {
        return $ticket->getState() === TicketState::Valid && $ticket->getEntries() === [];
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;
use Yiggle\Hive\Ticket\Application\News\LateTickets;
use Yiggle\Hive\Ticket\Application\Plan\TicketPlan;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\TicketState;

/**
 * Keeps the tickets of a registration or an order in step with what was bought: one for everybody in it.
 *
 * @internal
 */
final readonly class TicketMaker
{
    public function __construct(
        private TicketPlan $plan,
        private TicketRepositoryInterface $tickets,
        private SiteClock $clock,
        private LateTickets $late,
    ) {
    }

    /**
     * Also for a registration that has them: names follow a correction, and somebody added gets one. Nobody gets another code.
     */
    public function bringUpToDate(SubmissionInterface $submission): void
    {
        $made = $this->tickets->ofSubmission($submission->getUuid());
        if ($submission->getStatus() !== SubmissionStatus::Completed || $submission->getData() === [] || self::isCancelled($made)) {
            return;
        }
        $now = $this->clock->now();
        $planned = $this->plan->of($submission);
        $new = [];
        foreach ($planned as $index => $one) {
            $ticket = $made[$index] ?? null;
            if ($ticket === null) {
                $this->tickets->add($new[] = $one->ofRegistration($submission, $index + 1, $now));

                continue;
            }
            $ticket->follow($one);
            $ticket->moveTo(self::stateAgain($ticket), $now);
        }
        foreach (\array_slice($made, \count($planned)) as $surplus) {
            $surplus->moveTo(TicketState::Cancelled, $now);
        }
        $this->tickets->flush();
        $this->late->tell($new);
    }

    /**
     * Stored with the next flush.
     */
    public function cancel(SubmissionInterface $submission): void
    {
        foreach ($this->tickets->ofSubmission($submission->getUuid()) as $ticket) {
            $ticket->moveTo(TicketState::Cancelled, $this->clock->now());
        }
    }

    /**
     * Stored with the next flush.
     */
    public function forgetNames(SubmissionInterface $submission): void
    {
        foreach ($this->tickets->ofSubmission($submission->getUuid()) as $ticket) {
            $ticket->nameIt(null, null);
        }
    }

    /**
     * Somebody who was taken out and is back has their ticket back.
     */
    private static function stateAgain(Ticket $ticket): TicketState
    {
        return $ticket->getState() === TicketState::Cancelled && $ticket->getCalledOffBy() === null && ! LateTickets::isOff($ticket) ? TicketState::Valid : $ticket->getState();
    }

    /**
     * With its registration.
     *
     * @param list<Ticket> $made
     */
    private static function isCancelled(array $made): bool
    {
        return $made !== [] && array_all($made, static fn (Ticket $ticket): bool => $ticket->getState() === TicketState::Cancelled);
    }
}

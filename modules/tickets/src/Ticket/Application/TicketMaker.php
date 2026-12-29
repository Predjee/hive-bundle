<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Application\Entries\CountedEntriesInterface;
use Yiggle\Hive\Submission\Application\Entries\CountedEntry;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\TicketTermsRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\TicketState;

/**
 * Keeps the tickets of a registration in step with its answers: one for everybody in it.
 *
 * @internal
 */
final readonly class TicketMaker
{
    /**
     * Somebody who fills in a million gets no million.
     */
    private const int MOST = 500;

    public function __construct(
        private TicketTermsRepositoryInterface $terms,
        private TicketRepositoryInterface $tickets,
        private CountedEntriesInterface $entries,
        private SiteClock $clock,
    ) {
    }

    /**
     * Also for a registration that has them: names follow a correction, and somebody added gets one. Nobody gets another code.
     */
    public function bringUpToDate(SubmissionInterface $submission): void
    {
        $terms = $this->terms->ofForm($submission->getForm()->getUuid());
        $made = $this->tickets->ofSubmission($submission->getUuid());
        $cancelled = array_filter($made, static fn (Ticket $ticket): bool => $ticket->getState() === TicketState::Cancelled);
        if ($terms === null || $submission->getStatus() !== SubmissionStatus::Completed || $submission->getData() === [] || ($made !== [] && \count($cancelled) === \count($made))) {
            return;
        }
        $now = $this->clock->now();
        $entries = \array_slice($this->entries->of($submission, $terms->getQuestion()), 0, self::MOST);
        foreach ($entries as $index => $entry) {
            $this->tickets->add($this->filled($made[$index] ?? new Ticket($submission, $index + 1, $now), $entry, $now));
        }
        foreach (\array_slice($made, \count($entries)) as $surplus) {
            $surplus->moveTo(TicketState::Cancelled, $now);
        }
        $this->tickets->flush();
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
            $ticket->isFor(null, null);
        }
    }

    private function filled(Ticket $ticket, CountedEntry $entry, \DateTimeImmutable $now): Ticket
    {
        $ticket->isFor($entry->name, $entry->kind);
        $ticket->moveTo($ticket->getState() === TicketState::Cancelled ? TicketState::Valid : $ticket->getState(), $now);

        return $ticket;
    }
}

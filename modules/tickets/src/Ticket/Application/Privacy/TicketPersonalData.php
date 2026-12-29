<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Privacy;

use Yiggle\Hive\Submission\Application\Privacy\PersonalDataSectionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TicketEntry;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;

/**
 * When somebody came in is about them.
 *
 * @internal
 */
final readonly class TicketPersonalData implements PersonalDataSectionInterface
{
    public function __construct(
        private TicketRepositoryInterface $tickets,
    ) {
    }

    #[\Override]
    public function key(): string
    {
        return 'tickets';
    }

    #[\Override]
    public function label(): string
    {
        return 'Tickets';
    }

    #[\Override]
    public function summarize(SubmissionInterface $submission): string
    {
        return implode(', ', array_map(static fn (Ticket $ticket): string => $ticket->getCode(), $this->tickets->ofSubmission($submission->getUuid())));
    }

    #[\Override]
    public function export(SubmissionInterface $submission): array
    {
        return array_map(static fn (Ticket $ticket): array => [
            'code' => $ticket->getCode(),
            'name' => $ticket->getHolder(),
            'kind' => $ticket->getLabel(),
            'state' => $ticket->getState()->value,
            'time' => $ticket->getSlot()?->getStartsAt()->format(\DATE_ATOM),
            'timesOfParts' => array_map(static fn (TimeSlot $slot): string => $slot->getStartsAt()->format(\DATE_ATOM), $ticket->getPartSlots()),
            'cameInAt' => array_map(static fn (TicketEntry $entry): string => $entry->getAt()->format(\DATE_ATOM), $ticket->getEntries()),
            'wentOutAt' => array_values(array_filter(array_map(static fn (TicketEntry $entry): ?string => $entry->getLeftAt()?->format(\DATE_ATOM), $ticket->getEntries()))),
        ], $this->tickets->ofSubmission($submission->getUuid()));
    }
}

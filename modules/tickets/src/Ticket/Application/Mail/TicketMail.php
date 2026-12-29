<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Mail;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailFile;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Notification\Application\Mail\Port\MailAttachmentProviderInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailContextProviderInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPartsInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPlace;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Ticket\Application\Calendar\CalendarFile;
use Yiggle\Hive\Ticket\Application\TicketLinkInterface;
use Yiggle\Hive\Ticket\Application\TicketPicture;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\TicketState;

/**
 * The way to the tickets in every mail about a registration, and the tickets themselves with the one that confirms it.
 *
 * @internal
 */
final readonly class TicketMail implements MailAttachmentProviderInterface, MailContextProviderInterface, MailPartsInterface
{
    /**
     * A class of thirty gets the page with all of them, not thirty files.
     */
    private const int MOST_FILES = 8;

    public function __construct(
        private TicketRepositoryInterface $tickets,
        private TicketPicture $picture,
        private TicketLinkInterface $link,
        private TicketCards $cards,
        private CalendarFile $calendar,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function templates(): array
    {
        return [
            MailPlace::Lead->value => '@YiggleHive/ticket/mail/_tickets',
        ];
    }

    #[\Override]
    public function context(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array
    {
        $tickets = $this->valid($submission);
        $count = \count($tickets);

        return [
            'ticketCount' => $count,
            'ticketCards' => $this->cards->of($tickets, $this->translator->getLocale()),
            'ticketsUrl' => $count === 0 ? null : $this->link->of($submission),
        ];
    }

    #[\Override]
    public function attachments(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array
    {
        $tickets = $statusMail === null ? $this->valid($submission) : [];

        $pictures = \count($tickets) > self::MOST_FILES ? [] : array_map(fn (Ticket $ticket): MailFile => new MailFile(
            $this->picture->png($ticket->getCode()),
            \sprintf('ticket-%d-%s.png', $ticket->getPlace(), $ticket->getCode()),
            'image/png',
        ), $tickets);
        $calendar = $this->calendar->of($tickets);

        return $calendar === null ? $pictures : [...$pictures, new MailFile($calendar, 'calendar.ics', 'text/calendar')];
    }

    /**
     * @return list<Ticket>
     */
    private function valid(SubmissionInterface $submission): array
    {
        return array_values(array_filter($this->tickets->ofSubmission($submission->getUuid()), static fn (Ticket $ticket): bool => $ticket->getState() === TicketState::Valid));
    }
}

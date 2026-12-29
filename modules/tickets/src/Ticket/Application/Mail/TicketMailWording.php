<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Mail;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailWording;
use Yiggle\Hive\Notification\Application\Mail\Port\MailWordingInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\TicketState;

/**
 * Who has a ticket reads what it is for, not that a form was sent.
 *
 * @internal
 */
final readonly class TicketMailWording implements MailWordingInterface
{
    public function __construct(
        private TicketRepositoryInterface $tickets,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function wording(FormInterface $form, SubmissionInterface $submission): ?MailWording
    {
        $tickets = array_filter($this->tickets->ofSubmission($submission->getUuid()), static fn (Ticket $ticket): bool => $ticket->getState() === TicketState::Valid);
        if ($tickets === []) {
            return null;
        }
        $about = [
            '%event%' => implode(', ', array_unique(array_map(static fn (Ticket $ticket): string => $ticket->getOccasion()->getTitle(), $tickets))),
            '%count%' => \count($tickets),
        ];

        return new MailWording($this->translator->trans('yiggle_hive.tickets.mail.subject', $about, 'yiggle_hive'), $this->translator->trans('yiggle_hive.tickets.mail.intro', $about, 'yiggle_hive'));
    }
}

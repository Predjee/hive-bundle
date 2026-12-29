<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Times;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\OwnMailInterface;
use Yiggle\Hive\Ticket\Application\Offer\TimeTexts;
use Yiggle\Hive\Ticket\Application\TicketLinkInterface;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;

/**
 * So the last mail somebody has about it says the right time.
 *
 * @internal
 */
final readonly class TimeChangedMail
{
    public function __construct(
        private OwnMailInterface $mail,
        private TicketLinkInterface $link,
        private TimeTexts $times,
        private FormLocaleInterface $locale,
        private TranslatorInterface $translator,
    ) {
    }

    public function send(Ticket $ticket, TimeSlot $slot): void
    {
        $submission = $ticket->getSubmission();
        if ($submission === null) {
            return;
        }
        $locale = $this->locale->of($submission->getForm());
        $event = $ticket->getOccasion()->getTitle();
        $this->mail->send($submission, $this->translator->trans('yiggle_hive.tickets.mail.time_subject', [
            '%event%' => $event,
        ], 'yiggle_hive', $locale), '@YiggleHive/ticket/mail/news', [
            'text' => $this->translator->trans('yiggle_hive.tickets.mail.time_text', [
                '%time%' => ($slot->getPart() === null ? '' : $slot->getPart()->getName() . ': ') . $this->times->full($slot, $locale),
            ], 'yiggle_hive', $locale),
            'event' => $event,
            'moneyBack' => null,
            'ticketsUrl' => $this->link->of($submission),
        ]);
    }
}

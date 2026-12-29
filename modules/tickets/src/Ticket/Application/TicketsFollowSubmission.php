<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Submission\Domain\Event\SubmissionAnonymizedEvent;
use Yiggle\Hive\Submission\Domain\Event\SubmissionAnswersCorrectedEvent;
use Yiggle\Hive\Submission\Domain\Event\SubmissionCancelledEvent;
use Yiggle\Hive\Submission\Domain\Event\SubmissionCompletedEvent;

/**
 * Made right away, as the mail that confirms the registration brings them.
 *
 * @internal
 */
final readonly class TicketsFollowSubmission
{
    public function __construct(
        private TicketMaker $maker,
    ) {
    }

    #[AsEventListener]
    public function make(SubmissionCompletedEvent $event): void
    {
        $this->maker->bringUpToDate($event->submission);
    }

    #[AsEventListener]
    public function correct(SubmissionAnswersCorrectedEvent $event): void
    {
        $this->maker->bringUpToDate($event->submission);
    }

    #[AsEventListener]
    public function cancel(SubmissionCancelledEvent $event): void
    {
        $this->maker->cancel($event->submission);
    }

    #[AsEventListener]
    public function forget(SubmissionAnonymizedEvent $event): void
    {
        $this->maker->forgetNames($event->submission);
    }
}

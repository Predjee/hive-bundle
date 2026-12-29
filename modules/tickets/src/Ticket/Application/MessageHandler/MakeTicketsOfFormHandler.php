<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;
use Yiggle\Hive\Ticket\Application\Message\MakeTicketsOfForm;
use Yiggle\Hive\Ticket\Application\TicketMaker;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class MakeTicketsOfFormHandler
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private TicketMaker $maker,
    ) {
    }

    public function __invoke(MakeTicketsOfForm $message): void
    {
        foreach ($this->submissions->iterateByFormUuid($message->formUuid) as $submission) {
            $this->maker->bringUpToDate($submission);
        }
    }
}

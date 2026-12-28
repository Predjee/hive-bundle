<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Linking\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Crm\Application\Linking\ContactLinker;
use Yiggle\Hive\Crm\Application\Linking\Message\RelinkContact;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class RelinkContactHandler
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private ContactLinker $linker,
    ) {
    }

    public function __invoke(RelinkContact $message): void
    {
        $submission = $this->submissions->findByUuid($message->submissionUuid);
        if ($submission !== null) {
            $this->linker->follow($submission, $message->previousEmail);
        }
    }
}

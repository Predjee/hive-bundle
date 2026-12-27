<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin\MessageHandler;

use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Submission\Application\Admin\Message\MarkSubmissionHandledMessage;
use Yiggle\Hive\Submission\Application\Admin\SubmissionActivity;
use Yiggle\Hive\Submission\Application\Admin\SubmissionActivityLogInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionNotFound;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class MarkSubmissionHandledMessageHandler
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private SubmissionActivityLogInterface $activity,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(MarkSubmissionHandledMessage $message): void
    {
        $submission = $this->submissions->findByUuid($message->uuid) ?? throw SubmissionNotFound::withUuid($message->uuid);
        if (($submission->getHandledAt() !== null) === $message->handled) {
            return;
        }
        $message->handled ? $submission->markHandled($this->clock->now()) : $submission->markUnhandled();
        $this->activity->record(SubmissionActivity::modified($submission));
    }
}

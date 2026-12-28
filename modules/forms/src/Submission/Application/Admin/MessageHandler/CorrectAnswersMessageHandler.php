<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Submission\Application\Admin\Message\CorrectAnswersMessage;
use Yiggle\Hive\Submission\Application\Admin\SubmissionActivity;
use Yiggle\Hive\Submission\Application\Admin\SubmissionActivityLogInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionNotFound;
use Yiggle\Hive\Submission\Application\Answers\CustomerEmailAnswer;
use Yiggle\Hive\Submission\Application\Answers\TypedAnswers;
use Yiggle\Hive\Submission\Application\Flow\SubmissionAnswerRecorder;
use Yiggle\Hive\Submission\Domain\Event\SubmissionEmailCorrectedEvent;
use Yiggle\Hive\Submission\Domain\Model\AnswerNotCorrected;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class CorrectAnswersMessageHandler
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private SubmissionAnswerRecorder $recorder,
        private SubmissionActivityLogInterface $activity,
    ) {
    }

    /**
     * @return SubmissionEmailCorrectedEvent|null to dispatch once this is stored, as whoever hears it reads the submission again
     *
     * @throws AnswerNotCorrected
     */
    public function __invoke(CorrectAnswersMessage $message): ?SubmissionEmailCorrectedEvent
    {
        $submission = $this->submissions->findByUuid($message->uuid);
        if (! $submission instanceof Submission) {
            throw SubmissionNotFound::withUuid($message->uuid);
        }
        $corrected = TypedAnswers::of($submission)->correct($submission, $message->answers);
        if ($corrected === $submission->getData()) {
            return null;
        }
        $previous = CustomerEmailAnswer::of($submission);
        $this->recorder->correct($submission, $corrected);
        $this->activity->record(SubmissionActivity::modified($submission));
        $email = CustomerEmailAnswer::of($submission);

        return $previous === null || $email === null || $email->email === $previous->email ? null : new SubmissionEmailCorrectedEvent($submission, $previous->email, $email->email);
    }
}

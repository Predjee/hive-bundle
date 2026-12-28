<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Submission\Application\Admin\Message\CorrectEmailMessage;
use Yiggle\Hive\Submission\Application\Admin\SubmissionActivity;
use Yiggle\Hive\Submission\Application\Admin\SubmissionActivityLogInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionNotFound;
use Yiggle\Hive\Submission\Application\Answers\CustomerEmailAnswer;
use Yiggle\Hive\Submission\Application\Flow\SubmissionAnswerRecorder;
use Yiggle\Hive\Submission\Domain\Event\SubmissionEmailCorrectedEvent;
use Yiggle\Hive\Submission\Domain\Model\EmailNotCorrected;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class CorrectEmailMessageHandler
{
    private const int MAX_LENGTH = 254;

    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private SubmissionAnswerRecorder $answers,
        private SubmissionActivityLogInterface $activity,
        private EventDispatcherInterface $events,
    ) {
    }

    /**
     * @throws EmailNotCorrected
     */
    public function __invoke(CorrectEmailMessage $message): void
    {
        $submission = $this->submissions->findByUuid($message->uuid);
        if (! $submission instanceof Submission) {
            throw SubmissionNotFound::withUuid($message->uuid);
        }
        $given = CustomerEmailAnswer::of($submission) ?? throw EmailNotCorrected::noneGiven();
        $email = trim($message->email);
        if (mb_strlen($email) > self::MAX_LENGTH || filter_var($email, \FILTER_VALIDATE_EMAIL) === false) {
            throw EmailNotCorrected::invalid();
        }
        if ($email === $given->email) {
            return;
        }
        $this->answers->correct($submission, $given->replacedBy($email));
        $this->activity->record(SubmissionActivity::modified($submission));
        $this->events->dispatch(new SubmissionEmailCorrectedEvent($submission, $given->email, $email));
    }
}

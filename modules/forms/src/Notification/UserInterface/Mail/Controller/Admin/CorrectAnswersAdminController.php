<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\UserInterface\Mail\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\ConfirmationResenderInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\Message\CorrectAnswersMessage;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Answers\CustomerEmailAnswer;
use Yiggle\Hive\Submission\Application\Answers\TypedAnswer;
use Yiggle\Hive\Submission\Application\Answers\TypedAnswers;
use Yiggle\Hive\Submission\Domain\Event\SubmissionAnswersCorrectedEvent;
use Yiggle\Hive\Submission\Domain\Event\SubmissionEmailCorrectedEvent;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * What was mistyped, corrected and mailed again in one go.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
final readonly class CorrectAnswersAdminController
{
    private const string PATH = '/admin/api/hive/submissions/{uuid}/answers';

    public function __construct(
        private GrantedSubmissions $submissions,
        private ConfirmationResenderInterface $resender,
        private AdminCommands $commands,
        private TranslatorInterface $translator,
        private EventDispatcherInterface $events,
    ) {
    }

    #[Route(self::PATH, name: 'hive_submissions_answers', methods: ['GET'])]
    public function show(string $uuid): JsonResponse
    {
        $submission = $this->submissions->get($uuid, PermissionTypes::EDIT);
        $typed = TypedAnswers::of($submission);

        return new JsonResponse([
            'answers' => array_map(static fn (TypedAnswer $answer): array => [
                'key' => $answer->key(),
                'label' => $answer->label,
                'type' => $answer->type,
                'value' => $answer->value,
            ], $typed->answers),
            'email' => CustomerEmailAnswer::of($submission)?->key,
            'order' => $typed->leavesOut,
            // Before that there is no confirmation to send again.
            'finished' => $submission->getStatus() === SubmissionStatus::Completed,
        ]);
    }

    #[Route(self::PATH, name: 'hive_submissions_answers_correct', methods: ['POST'])]
    public function correct(string $uuid, Request $request): JsonResponse
    {
        $submission = $this->submissions->get($uuid, PermissionTypes::EDIT);
        $data = $request->getPayload();
        $corrected = $this->commands->send(new CorrectAnswersMessage($uuid, $data->all('answers')));
        $this->events->dispatch(new SubmissionAnswersCorrectedEvent($submission));
        if ($corrected instanceof SubmissionEmailCorrectedEvent) {
            $this->events->dispatch($corrected);
        }
        $wanted = $data->getBoolean('resend') && $submission->getStatus() === SubmissionStatus::Completed;
        $sent = $wanted && $this->resender->resend($submission)->isSent();

        return new JsonResponse([
            'message' => $this->translator->trans(match (true) {
                $sent => 'yiggle_hive.submission.inbox.correct.done_and_sent',
                $wanted => 'yiggle_hive.submission.inbox.correct.done_not_sent',
                default => 'yiggle_hive.submission.inbox.correct.done',
            }, [], 'admin', $request->getLocale()),
        ]);
    }
}

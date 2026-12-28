<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\UserInterface\Mail\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\ConfirmationResenderInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\Message\CorrectEmailMessage;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Answers\CustomerEmailAnswer;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * A mistyped address, corrected and mailed again in one go.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
final readonly class CustomerEmailAdminController
{
    private const string PATH = '/admin/api/hive/submissions/{uuid}/email';

    public function __construct(
        private GrantedSubmissions $submissions,
        private ConfirmationResenderInterface $resender,
        private AdminCommands $commands,
        private TranslatorInterface $translator,
    ) {
    }

    #[Route(self::PATH, name: 'hive_submissions_email', methods: ['GET'])]
    public function show(string $uuid): JsonResponse
    {
        $submission = $this->submissions->get($uuid, PermissionTypes::EDIT);

        return new JsonResponse([
            'email' => CustomerEmailAnswer::of($submission)?->email,
            // Before that there is no confirmation to send again.
            'finished' => $submission->getStatus() === SubmissionStatus::Completed,
        ]);
    }

    #[Route(self::PATH, name: 'hive_submissions_email_correct', methods: ['POST'])]
    public function correct(string $uuid, Request $request): JsonResponse
    {
        $submission = $this->submissions->get($uuid, PermissionTypes::EDIT);
        $data = $request->getPayload();
        $this->commands->send(new CorrectEmailMessage($uuid, $data->getString('email')));
        $wanted = $data->getBoolean('resend') && $submission->getStatus() === SubmissionStatus::Completed;
        $sent = $wanted && $this->resender->resend($submission)->isSent();

        return new JsonResponse([
            'message' => $this->translator->trans(match (true) {
                $sent => 'yiggle_hive.submission.inbox.email.corrected_and_sent',
                $wanted => 'yiggle_hive.submission.inbox.email.corrected_not_sent',
                default => 'yiggle_hive.submission.inbox.email.corrected',
            }, [], 'admin', $request->getLocale()),
        ]);
    }
}

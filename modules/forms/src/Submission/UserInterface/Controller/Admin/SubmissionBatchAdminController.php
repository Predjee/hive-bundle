<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Admin\Input\BatchInput;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\Message\MarkSubmissionHandledMessage;
use Yiggle\Hive\Submission\Application\Admin\Message\RemoveSubmissionMessage;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Admin\SubmissionNotFound;
use Yiggle\Hive\Submission\Domain\Model\SubmissionMustStay;

/**
 * Several submissions at once, each checked on its own form. One that somebody else removed in the meantime is passed over.
 *
 * @internal
 */
#[AsController]
final readonly class SubmissionBatchAdminController
{
    private const string PATH = '/admin/api/hive/submission-batches/';

    public function __construct(
        private GrantedSubmissions $submissions,
        private AdminCommands $commands,
        private TranslatorInterface $translator,
    ) {
    }

    #[Route(self::PATH . 'handled', name: 'hive_submission_batch_handled', methods: ['POST'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function handled(#[MapRequestPayload] BatchInput $batch, Request $request): JsonResponse
    {
        $handled = $request->getPayload()->getBoolean('handled', true);

        return $this->each($batch, PermissionTypes::EDIT, static fn (string $uuid): MarkSubmissionHandledMessage => new MarkSubmissionHandledMessage($uuid, $handled), $handled ? 'handled' : 'unhandled', $request);
    }

    #[Route(self::PATH . 'removed', name: 'hive_submission_batch_removed', methods: ['POST'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::DELETE)]
    public function removed(#[MapRequestPayload] BatchInput $batch, Request $request): JsonResponse
    {
        return $this->each($batch, PermissionTypes::DELETE, static fn (string $uuid): RemoveSubmissionMessage => new RemoveSubmissionMessage($uuid), 'removed', $request);
    }

    /**
     * @param \Closure(string): object $message
     */
    private function each(BatchInput $batch, string $permission, \Closure $message, string $outcome, Request $request): JsonResponse
    {
        $done = $refused = 0;
        foreach ($batch->ids as $uuid) {
            try {
                $this->submissions->get($uuid, $permission);
                $this->commands->send($message($uuid));
                ++$done;
            } catch (SubmissionNotFound) {
                continue;
            } catch (SubmissionMustStay) {
                ++$refused;
            }
        }

        return new JsonResponse([
            'done' => $done,
            'refused' => $refused,
            'message' => $this->translator->trans($refused > 0 ? 'yiggle_hive.submission.inbox.batch.done.partly_removed' : 'yiggle_hive.submission.inbox.batch.done.' . $outcome, [
                '{count}' => $done,
                '{refused}' => $refused,
            ], 'admin', $request->getLocale()),
        ]);
    }
}

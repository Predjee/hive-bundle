<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;
use Yiggle\Hive\Submission\Application\Admin\Message\RemoveSubmissionMessage;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Admin\SubmissionNotFound;

/**
 * @internal
 */
#[AsController]
final class RemoveSubmissionAdminController
{
    use HandlesSynchronously;

    public function __construct(
        private readonly GrantedSubmissions $submissions,
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
    ) {
        $this->messageBus = $messageBus;
    }

    #[Route('/admin/api/hive/submissions/{uuid}', name: 'hive_submissions_delete', methods: ['DELETE'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::DELETE)]
    public function __invoke(string $uuid): JsonResponse
    {
        $this->submissions->get($uuid, PermissionTypes::DELETE);
        try {
            $this->handleSynchronously(new Envelope(new RemoveSubmissionMessage($uuid), [new EnableFlushStamp()]));
        } catch (SubmissionNotFound) {
            throw new NotFoundHttpException();
        }

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}

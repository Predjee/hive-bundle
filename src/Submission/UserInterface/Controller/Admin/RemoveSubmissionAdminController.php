<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\Message\RemoveSubmissionMessage;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * @internal
 */
#[AsController]
final readonly class RemoveSubmissionAdminController
{
    public function __construct(
        private GrantedSubmissions $submissions,
        private AdminCommands $commands,
    ) {
    }

    #[Route('/admin/api/hive/submissions/{uuid}', name: 'hive_submissions_delete', methods: ['DELETE'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::DELETE)]
    public function __invoke(string $uuid): JsonResponse
    {
        $this->submissions->get($uuid, PermissionTypes::DELETE);
        $this->commands->send(new RemoveSubmissionMessage($uuid));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}

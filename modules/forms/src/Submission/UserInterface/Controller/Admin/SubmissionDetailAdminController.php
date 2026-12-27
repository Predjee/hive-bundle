<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailView;

/**
 * Other contexts add detail sections through tagged hooks.
 *
 * @internal
 */
#[AsController]
final readonly class SubmissionDetailAdminController
{
    public function __construct(
        private GrantedSubmissions $submissions,
        private SubmissionDetailView $detail,
    ) {
    }

    #[Route('/admin/api/hive/submissions/{uuid}', name: 'hive_submissions_detail', methods: ['GET'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(string $uuid, Request $request): JsonResponse
    {
        return new JsonResponse($this->detail->of($this->submissions->get($uuid, PermissionTypes::VIEW), $request->getLocale()));
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Admin\GrantedForms;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Export\ExportFilterFactory;

/**
 * @internal What the export dialog offers for a form.
 */
#[AsController]
final readonly class SubmissionExportOptionsController
{
    public function __construct(
        private GrantedForms $forms,
        private ExportFilterFactory $filters,
    ) {
    }

    #[Route('/admin/api/hive/forms/{id}/export-options', name: 'hive_admin_export_options', methods: ['GET'])]
    #[RequiresPermission(SubmissionAdminKeys::EXPORT_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(string $id, Request $request): JsonResponse
    {
        return new JsonResponse($this->filters->options($this->forms->get($id, SubmissionAdminKeys::EXPORT_SECURITY_CONTEXT, PermissionTypes::VIEW), $request->getLocale()));
    }
}

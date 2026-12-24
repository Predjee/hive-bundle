<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Form\Application\Admin\Overview\FormOverview;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;

/**
 * Each block and warning checks its own permission.
 *
 * @internal
 */
final class FormOverviewAdminController extends AbstractController
{
    public function __construct(
        private readonly FormRepositoryInterface $forms,
        private readonly FormOverview $overview,
        private readonly FormAccessInterface $formAccess,
    ) {
    }

    #[Route('/admin/api/hive/forms/{id}/overview', name: 'hive_admin_form_overview', methods: ['GET'])]
    #[RequiresPermission(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(string $id): JsonResponse
    {
        $this->formAccess->isGranted($id, FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::VIEW) || throw new AccessDeniedHttpException();
        $form = $this->forms->findWithStructure($id);
        if (! $form) {
            return new JsonResponse([
                'message' => 'Not found',
            ], 404);
        }

        return new JsonResponse($this->overview->of($form));
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * A form whose submissions the editor may export.
 *
 * @internal
 */
final readonly class ExportableForms
{
    public function __construct(
        private FormRepositoryInterface $forms,
        private FormAccessInterface $formAccess,
    ) {
    }

    public function get(string $id): FormInterface
    {
        $this->formAccess->isGranted($id, SubmissionAdminKeys::EXPORT_SECURITY_CONTEXT, PermissionTypes::VIEW) || throw new AccessDeniedHttpException();

        return $this->forms->findByUuid($id) ?? throw new NotFoundHttpException();
    }
}

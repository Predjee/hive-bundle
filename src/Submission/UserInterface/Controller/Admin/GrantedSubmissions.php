<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Admin;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * A submission the editor may act on, checked against the permissions on its form.
 *
 * @internal
 */
final readonly class GrantedSubmissions
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private FormAccessInterface $formAccess,
    ) {
    }

    public function get(string $uuid, string $permission): SubmissionInterface
    {
        $submission = $this->submissions->findByUuid($uuid) ?? throw new NotFoundHttpException();
        $this->formAccess->isGranted($submission->getForm()->getUuid(), SubmissionAdminKeys::SECURITY_CONTEXT, $permission) || throw new AccessDeniedHttpException();

        return $submission;
    }
}

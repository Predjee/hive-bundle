<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Yiggle\Hive\Form\Application\Admin\GrantedForms;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * A submission the editor may act on: the permissions are on its form.
 *
 * @api
 */
final readonly class GrantedSubmissions
{
    /**
     * @internal autowire it
     */
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private GrantedForms $forms,
    ) {
    }

    /**
     * @throws AccessDeniedException
     * @throws SubmissionNotFound
     */
    public function get(string $uuid, string $permission, string $securityContext = SubmissionAdminKeys::SECURITY_CONTEXT): SubmissionInterface
    {
        $submission = $this->submissions->findByUuid($uuid) ?? throw SubmissionNotFound::withUuid($uuid);
        $this->forms->require($submission->getForm()->getUuid(), $securityContext, $permission);

        return $submission;
    }
}

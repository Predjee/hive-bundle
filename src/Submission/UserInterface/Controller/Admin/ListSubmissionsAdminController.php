<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Submission\Application\Admin\Inbox\InboxPage;
use Yiggle\Hive\Submission\Application\Admin\Inbox\InboxPageRequest;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Domain\Model\FollowUpIsOff;

/**
 * Other contexts add list columns through tagged hooks.
 *
 * @internal
 */
#[AsController]
final readonly class ListSubmissionsAdminController
{
    public function __construct(
        private FormRepositoryInterface $forms,
        private FormAccessInterface $formAccess,
        private InboxPage $inbox,
    ) {
    }

    #[Route('/admin/api/hive/forms/{id}/submissions', name: 'hive_submissions_list', methods: ['GET'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(string $id, Request $request): JsonResponse
    {
        $this->formAccess->isGranted($id, SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW) || throw new AccessDeniedHttpException();
        $form = $this->forms->findByUuid($id) ?? throw new NotFoundHttpException();
        $query = $request->query;
        $page = InboxPageRequest::of(
            $query->getInt('page', 1),
            $query->has('limit') ? $query->getInt('limit') : null,
            $query->getString('search'),
            $query->getString('chip'),
            $query->all('filter'),
            $request->getLocale(),
        );

        try {
            return new JsonResponse($this->inbox->of($form, $page));
        } catch (FollowUpIsOff|\InvalidArgumentException $exception) {
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        }
    }
}

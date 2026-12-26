<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Admin\GrantedForms;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\ListQuery;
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
        private GrantedForms $grantedForms,
        private InboxPage $inbox,
    ) {
    }

    #[Route('/admin/api/hive/forms/{id}/submissions', name: 'hive_submissions_list', methods: ['GET'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(string $id, #[MapQueryString] ListQuery $list, Request $request): JsonResponse
    {
        $form = $this->grantedForms->get($id, SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);
        $page = InboxPageRequest::of($list->page(), $list->limit(), (string) $list->search(), $list->chip, $list->filter, $request->getLocale());

        try {
            return new JsonResponse($this->inbox->of($form, $page));
        } catch (FollowUpIsOff|\InvalidArgumentException $exception) {
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        }
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Admin\GrantedForms;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Submission\Application\Admin\Inbox\InboxAnswerFilters;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * @internal
 */
final class InboxFilterController extends AbstractController
{
    public function __construct(
        private readonly GrantedForms $grantedForms,
        private readonly InboxAnswerFilters $answerFilters,
    ) {
    }

    #[Route('/admin/api/hive/forms/{id}/inbox-filters', name: 'hive_inbox_filters', methods: ['GET'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function questions(string $id, Request $request): JsonResponse
    {
        $form = $this->grantedForms->get($id, SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);

        return new JsonResponse([
            'questions' => $this->answerFilters->questions($form, $request->getLocale()),
        ]);
    }
}

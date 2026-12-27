<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Admin\GrantedForms;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\UserInterface\Assisted\AssistedEntryLink;
use Yiggle\Hive\Submission\UserInterface\Controller\Website\AssistedEntryController;

/**
 * Where an editor fills in a form for somebody else.
 *
 * @internal
 */
#[AsController]
#[Cache(public: false, noStore: true)]
#[Route('/admin/api/hive/forms/{id}/entry-link', name: 'hive_admin_form_entry_link', methods: ['GET'])]
final readonly class AssistedEntryLinkController
{
    public function __construct(
        private GrantedForms $grantedForms,
        private AssistedEntryLink $link,
        private TranslatorInterface $translator,
    ) {
    }

    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(Request $request, string $id): JsonResponse
    {
        $form = $this->grantedForms->get($id, SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT);
        if (! $form->isPublished()) {
            return new JsonResponse([
                'message' => $this->translator->trans('yiggle_hive.submission.assisted.not_online', [], 'admin', $request->getLocale()),
            ], Response::HTTP_CONFLICT);
        }

        return new JsonResponse([
            'url' => $this->link->to($request, AssistedEntryController::PATH . rawurlencode($form->getUuid())),
        ]);
    }
}

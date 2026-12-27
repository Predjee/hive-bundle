<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Crm\Application\Admin\ContactActivity;
use Yiggle\Hive\Crm\Application\Admin\ContactFamily;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Shared\UserInterface\Admin\ListQuery;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * What a contact sent, on the forms the editor may see.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
final readonly class ContactActivityAdminController
{
    public function __construct(
        private ContactActivity $activity,
        private ContactFamily $family,
        private FormAccessInterface $formAccess,
    ) {
    }

    #[Route('/admin/api/hive/contacts/{id}/activity', name: 'hive_contact_activity', methods: ['GET'])]
    public function __invoke(#[MapQueryString] ListQuery $list, string $id, Request $request): JsonResponse
    {
        $view = $list->chip === ContactActivity::ORDERS ? ContactActivity::ORDERS : ContactActivity::ALL;
        $denied = $this->formAccess->deniedFormUuids(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);
        $result = $this->activity->page($id, $view, $denied, $list->page(), $list->limit(), $request->getLocale());

        return ListAnswer::page('hive_contact_activity', $result['rows'], $result['total'], $list, [
            'counts' => $result['counts'],
            ...$this->family->of($id),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Crm\Application\Admin\ContactActivity;
use Yiggle\Hive\Crm\Application\Admin\ContactFamily;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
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
    private const int DEFAULT_LIMIT = 30;

    private const int MAX_LIMIT = 100;

    public function __construct(
        private ContactActivity $activity,
        private ContactFamily $family,
        private FormAccessInterface $formAccess,
    ) {
    }

    #[Route('/admin/api/hive/contacts/{id}/activity', name: 'hive_contact_activity', methods: ['GET'])]
    public function __invoke(string $id, Request $request): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(self::MAX_LIMIT, max(1, $request->query->getInt('limit', self::DEFAULT_LIMIT)));
        $view = $request->query->getString('chip') === ContactActivity::ORDERS ? ContactActivity::ORDERS : ContactActivity::ALL;
        $denied = $this->formAccess->deniedFormUuids(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);
        $result = $this->activity->page($id, $view, $denied, $page, $limit, $request->getLocale());

        return new JsonResponse([
            '_embedded' => [
                'hive_contact_activity' => $result['rows'],
            ],
            'total' => $result['total'],
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / $limit)),
            'limit' => $limit,
            'counts' => $result['counts'],
            ...$this->family->of($id),
        ]);
    }
}

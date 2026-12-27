<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Crm\Application\Admin\Message\MergeContactMessage;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;

/**
 * POST `{into}` says two contacts are one person; DELETE takes that back.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(CrmAdminKeys::CONTACTS_SECURITY_CONTEXT, PermissionTypes::EDIT)]
final readonly class MergeContactAdminController
{
    private const string PATH = '/admin/api/hive/contacts/{id}/merge';

    public function __construct(
        private AdminCommands $commands,
    ) {
    }

    #[Route(self::PATH, name: 'hive_contact_merge', methods: ['POST'])]
    public function merge(string $id, Request $request): JsonResponse
    {
        $this->commands->send(new MergeContactMessage($id, $request->getPayload()->getString('into')));

        return new JsonResponse(status: Response::HTTP_NO_CONTENT);
    }

    #[Route(self::PATH, name: 'hive_contact_merge_undo', methods: ['DELETE'])]
    public function undo(string $id): JsonResponse
    {
        $this->commands->send(new MergeContactMessage($id, null));

        return new JsonResponse(status: Response::HTTP_NO_CONTENT);
    }
}

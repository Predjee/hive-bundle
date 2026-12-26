<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Processing\Application\Admin\ProcessingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;

/**
 * @internal
 */
#[AsController]
final readonly class FailedMessagesAdminController
{
    public function __construct(
        private FailedMessageRows $rows,
    ) {
    }

    #[Route(ProcessingAdminKeys::API . '/failed-messages', name: 'hive_processing_failed_messages', methods: ['GET'])]
    #[RequiresPermission(ProcessingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(Request $request): JsonResponse
    {
        return ListAnswer::whole(ProcessingAdminKeys::RESOURCE_KEY_FAILED_MESSAGES, $this->rows->rows($request->getLocale()));
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Picking\Application\Admin\Message\StartRoundMessage;
use Yiggle\Hive\Picking\Application\Admin\PickingAdminKeys;
use Yiggle\Hive\Picking\Application\Round\WaitingOrders;
use Yiggle\Hive\Picking\Domain\Model\PickRound;
use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;

/**
 * What there is to pick, and a new round: `{orders: [ids]}`.
 *
 * @internal
 */
#[AsController]
final readonly class PickingAdminController
{
    public function __construct(
        private WaitingOrders $waiting,
        private EditorsInterface $editors,
        private AdminCommands $commands,
    ) {
    }

    #[Route('/admin/api/hive/picking', name: 'hive_picking', methods: ['GET'])]
    #[RequiresPermission(PickingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function overview(): JsonResponse
    {
        return new JsonResponse($this->waiting->overview());
    }

    #[Route('/admin/api/hive/picking', name: 'hive_picking_start', methods: ['POST'])]
    #[RequiresPermission(PickingAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function start(Request $request): JsonResponse
    {
        $orderIds = array_values(array_filter($request->getPayload()->all('orders'), is_string(...)));

        return new JsonResponse([
            'id' => $this->commands->write(new StartRoundMessage($orderIds, $this->editors->current()), PickRound::class)->getId(),
        ], Response::HTTP_CREATED);
    }
}

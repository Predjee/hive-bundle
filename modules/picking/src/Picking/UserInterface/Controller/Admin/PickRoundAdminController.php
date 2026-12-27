<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Picking\Application\Admin\Message\LeaveOrderMessage;
use Yiggle\Hive\Picking\Application\Admin\Message\PackOrderMessage;
use Yiggle\Hive\Picking\Application\Admin\Message\PickMessage;
use Yiggle\Hive\Picking\Application\Admin\PickingAdminKeys;
use Yiggle\Hive\Picking\Application\Round\RoundSheet;
use Yiggle\Hive\Picking\Domain\Model\PickRound;
use Yiggle\Hive\Picking\Domain\Repository\PickRoundRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;

/**
 * One round. Every change answers with the round as it is now.
 *
 * @internal
 */
#[AsController]
final readonly class PickRoundAdminController
{
    private const string PATH = '/admin/api/hive/picking/{id}';

    public function __construct(
        private PickRoundRepositoryInterface $rounds,
        private RoundSheet $sheet,
        private AdminCommands $commands,
    ) {
    }

    #[Route(self::PATH, name: 'hive_picking_round', methods: ['GET'])]
    #[RequiresPermission(PickingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function show(string $id, Request $request): JsonResponse
    {
        return new JsonResponse($this->sheet->of($this->rounds->get($id), $request->getLocale()));
    }

    /**
     * `{product, units, noMore}`: how many are in the boxes now.
     */
    #[Route(self::PATH . '/picked', name: 'hive_picking_picked', methods: ['POST'])]
    #[RequiresPermission(PickingAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function pick(string $id, Request $request): JsonResponse
    {
        $data = $request->getPayload();

        return $this->after(new PickMessage($id, $data->getString('product'), $data->getInt('units'), $data->getBoolean('noMore')), $request);
    }

    /**
     * `{trackingUrl, tellCustomer, label}`, all optional.
     */
    #[Route(self::PATH . '/orders/{orderId}/packed', name: 'hive_picking_packed', methods: ['POST'])]
    #[RequiresPermission(PickingAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function pack(string $id, string $orderId, Request $request): JsonResponse
    {
        $data = $request->getPayload();
        $link = trim($data->getString('trackingUrl'));

        return $this->after(new PackOrderMessage($id, $orderId, $link === '' ? null : $link, $data->getBoolean('tellCustomer', true), $data->getBoolean('label')), $request);
    }

    #[Route(self::PATH . '/orders/{orderId}', name: 'hive_picking_leave', methods: ['DELETE'])]
    #[RequiresPermission(PickingAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function leave(string $id, string $orderId, Request $request): JsonResponse
    {
        return $this->after(new LeaveOrderMessage($id, $orderId), $request);
    }

    private function after(object $message, Request $request): JsonResponse
    {
        return new JsonResponse($this->sheet->of($this->commands->write($message, PickRound::class), $request->getLocale()));
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Warehouse\Application\Admin\Message\CountGoodsMessage;
use Yiggle\Hive\Warehouse\Application\Admin\Message\MoveGoodsMessage;
use Yiggle\Hive\Warehouse\Application\Admin\Message\PutInMessage;
use Yiggle\Hive\Warehouse\Application\Admin\WarehouseAdminKeys;

/**
 * Places are known by their code, as it is what a scanner reads.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(WarehouseAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
final readonly class GoodsAdminController
{
    private const string PATH = '/admin/api/hive/warehouse/goods/';

    public function __construct(
        private AdminCommands $commands,
    ) {
    }

    /**
     * `{place, item, units, new}`
     */
    #[Route(self::PATH . 'put-in', name: 'hive_warehouse_put_in', methods: ['POST'])]
    public function putIn(Request $request): JsonResponse
    {
        $data = $request->getPayload();

        return $this->send(new PutInMessage($data->getString('place'), $data->getString('item'), $data->getInt('units'), $data->getBoolean('new', true)));
    }

    /**
     * `{from, to, item, units}`
     */
    #[Route(self::PATH . 'move', name: 'hive_warehouse_move', methods: ['POST'])]
    public function move(Request $request): JsonResponse
    {
        $data = $request->getPayload();

        return $this->send(new MoveGoodsMessage($data->getString('from'), $data->getString('to'), $data->getString('item'), $data->getInt('units')));
    }

    /**
     * `{place, item, units}`: what is really there.
     */
    #[Route(self::PATH . 'count', name: 'hive_warehouse_count', methods: ['POST'])]
    public function count(Request $request): JsonResponse
    {
        $data = $request->getPayload();

        return $this->send(new CountGoodsMessage($data->getString('place'), $data->getString('item'), $data->getInt('units', -1)));
    }

    private function send(object $message): JsonResponse
    {
        $this->commands->send($message);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}

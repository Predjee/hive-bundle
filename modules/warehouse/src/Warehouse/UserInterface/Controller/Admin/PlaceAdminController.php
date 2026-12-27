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
use Yiggle\Hive\Warehouse\Application\Admin\Message\AddPlacesMessage;
use Yiggle\Hive\Warehouse\Application\Admin\Message\ChangePlaceMessage;
use Yiggle\Hive\Warehouse\Application\Admin\Message\RemovePlaceMessage;
use Yiggle\Hive\Warehouse\Application\Admin\WarehouseAdminKeys;

/**
 * @internal
 */
#[AsController]
#[RequiresPermission(WarehouseAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
final readonly class PlaceAdminController
{
    private const string PATH = '/admin/api/hive/warehouse/places';

    public function __construct(
        private AdminCommands $commands,
    ) {
    }

    /**
     * `{from, to, reserve}`: one place, or a series such as A1-01 to A1-20.
     */
    #[Route(self::PATH, name: 'hive_warehouse_places_add', methods: ['POST'])]
    public function add(Request $request): JsonResponse
    {
        $data = $request->getPayload();

        return new JsonResponse([
            'added' => $this->commands->send(new AddPlacesMessage($data->getString('from'), $data->getString('to'), $data->getBoolean('reserve'))),
        ], Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_warehouse_place_change', methods: ['PUT'])]
    public function change(string $id, Request $request): JsonResponse
    {
        $data = $request->getPayload();
        $this->commands->send(new ChangePlaceMessage($id, $data->getString('code'), $data->getBoolean('reserve')));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_warehouse_place_remove', methods: ['DELETE'])]
    public function remove(string $id): JsonResponse
    {
        $this->commands->send(new RemovePlaceMessage($id));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}

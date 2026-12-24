<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\ShopSettings;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;

/**
 * @internal
 */
#[AsController]
final readonly class ShopSettingsDetailAdminController
{
    public function __construct(
        private ShopSettingsDocument $document,
    ) {
    }

    #[Route(ShopSettingsId::PATH, name: 'hive_shop_settings_detail', methods: ['GET'])]
    #[RequiresPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(string $id, Request $request): JsonResponse
    {
        ShopSettingsId::assertKnown($id);

        return new JsonResponse($this->document->current($request->getLocale()));
    }
}

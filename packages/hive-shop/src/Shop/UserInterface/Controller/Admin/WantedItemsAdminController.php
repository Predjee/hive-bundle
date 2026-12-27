<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Shop\Application\Stock\WantedItems;

/**
 * *Sales > Waiting for stock*: how many people wait for what is sold out.
 *
 * @internal
 */
#[AsController]
final readonly class WantedItemsAdminController
{
    public function __construct(
        private WantedItems $wanted,
    ) {
    }

    #[Route('/admin/api/hive/shop/wanted-items', name: 'hive_shop_wanted_items', methods: ['GET'])]
    #[RequiresPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(Request $request): JsonResponse
    {
        return ListAnswer::whole(ShopAdminKeys::RESOURCE_KEY_WANTED, $this->wanted->rows($request->query->getString('locale', $request->getLocale()), $request->getLocale()));
    }
}

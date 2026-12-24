<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\ShopSettings;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;

/**
 * @internal
 */
#[AsController]
final readonly class ShopTaxRatesAdminController
{
    public function __construct(
        private ShopTaxRatesDocument $document,
    ) {
    }

    #[Route(ShopSettingsId::PATH . '/tax-rates', name: 'hive_shop_settings_tax_rates', methods: ['GET'])]
    #[RequiresPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(string $id): JsonResponse
    {
        ShopSettingsId::assertKnown($id);

        return new JsonResponse($this->document->current());
    }
}

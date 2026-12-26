<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\ShopSettings;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Tax\Application\Admin\Message\RemoveTaxRateMessage;

/**
 * @internal Removes a VAT rate the administrator added, as a message over `sulu_message_bus`.
 */
#[AsController]
final readonly class RemoveShopTaxRateAdminController
{
    public function __construct(
        private ShopTaxRatesDocument $document,
        private AdminCommands $commands,
    ) {
    }

    #[Route(ShopSettingsId::PATH . '/tax-rates/{rateId}', name: 'hive_shop_settings_tax_rates_remove', methods: ['DELETE'], requirements: [
        'rateId' => '\d+',
    ])]
    #[RequiresPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $id, int $rateId): JsonResponse
    {
        ShopSettingsId::assertKnown($id);

        $this->commands->send(new RemoveTaxRateMessage($rateId));

        return new JsonResponse($this->document->current());
    }
}

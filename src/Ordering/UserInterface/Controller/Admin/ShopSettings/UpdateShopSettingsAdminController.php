<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\ShopSettings;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\Message\ModifyShopSettingsMessage;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;

/**
 * @internal Saves the shop settings as a message over `sulu_message_bus`.
 */
#[AsController]
final readonly class UpdateShopSettingsAdminController
{
    public function __construct(
        private ShopSettingsDocument $document,
        private AdminCommands $commands,
    ) {
    }

    #[Route(ShopSettingsId::PATH, name: 'hive_shop_settings_update', methods: ['PUT'])]
    #[RequiresPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $id, Request $request): JsonResponse
    {
        ShopSettingsId::assertKnown($id);

        $settings = $this->commands->send(new ModifyShopSettingsMessage($request->toArray()));
        if (! $settings instanceof ShopSettings) {
            throw new \LogicException(\sprintf('"%s" must be handled synchronously and return the settings.', ModifyShopSettingsMessage::class));
        }

        return new JsonResponse($this->document->of($settings, $request->getLocale()));
    }
}

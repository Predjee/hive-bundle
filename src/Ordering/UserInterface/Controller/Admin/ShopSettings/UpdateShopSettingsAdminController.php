<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\ShopSettings;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\Message\ModifyShopSettingsMessage;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\Application\Admin\Shop\InvalidShopSettings;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\AdminAnswers;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;

/**
 * @internal Saves the shop settings as a message over `sulu_message_bus`.
 */
#[AsController]
final class UpdateShopSettingsAdminController
{
    use HandlesSynchronously;

    public function __construct(
        private readonly ShopSettingsDocument $document,
        private readonly AdminAnswers $answers,
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
    ) {
        $this->messageBus = $messageBus;
    }

    #[Route(ShopSettingsId::PATH, name: 'hive_shop_settings_update', methods: ['PUT'])]
    #[RequiresPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $id, Request $request): JsonResponse
    {
        ShopSettingsId::assertKnown($id);

        try {
            $settings = $this->handleSynchronously(new Envelope(new ModifyShopSettingsMessage($request->toArray()), [new EnableFlushStamp()]));
        } catch (InvalidShopSettings $exception) {
            return $this->answers->invalidSetting($exception->getMessage(), $exception->property, $request->getLocale());
        }
        if (! $settings instanceof ShopSettings) {
            throw new \LogicException(\sprintf('"%s" must be handled synchronously and return the settings.', ModifyShopSettingsMessage::class));
        }

        return new JsonResponse($this->document->of($settings, $request->getLocale()));
    }
}

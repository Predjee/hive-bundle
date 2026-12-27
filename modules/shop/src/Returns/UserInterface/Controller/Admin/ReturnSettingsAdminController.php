<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Returns\Application\Admin\Message\ModifyReturnSettingsMessage;
use Yiggle\Hive\Returns\Application\Admin\ReturnSettingsFields;
use Yiggle\Hive\Returns\Domain\Model\ReturnSettings;
use Yiggle\Hive\Returns\Domain\Repository\ReturnSettingsRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ContentLocale;

/**
 * @internal
 */
#[AsController]
final readonly class ReturnSettingsAdminController
{
    private const string PATH = '/admin/api/hive/return-settings/{id}';

    private const string CONTEXT = OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT;

    public function __construct(
        private ReturnSettingsRepositoryInterface $settings,
        private ReturnSettingsFields $fields,
        private AdminCommands $commands,
    ) {
    }

    #[Route(self::PATH, name: 'hive_return_settings_detail', requirements: [
        'id' => ReturnSettings::ID,
    ], methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function detail(Request $request): JsonResponse
    {
        return $this->answer($this->settings->get(), $request);
    }

    #[Route(self::PATH, name: 'hive_return_settings_update', requirements: [
        'id' => ReturnSettings::ID,
    ], methods: ['PUT'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function update(Request $request): JsonResponse
    {
        return $this->answer($this->commands->write(new ModifyReturnSettingsMessage($request->getPayload()->all(), ContentLocale::of($request)), ReturnSettings::class), $request);
    }

    private function answer(ReturnSettings $settings, Request $request): JsonResponse
    {
        return new JsonResponse([
            'id' => ReturnSettings::ID,
            ...$this->fields->read($settings, ContentLocale::of($request)),
        ]);
    }
}

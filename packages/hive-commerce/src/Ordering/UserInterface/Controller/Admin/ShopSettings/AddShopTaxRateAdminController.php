<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\ShopSettings;

use Sulu\Component\Security\Authentication\UserInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Tax\Application\Admin\Input\AddTaxRateInput;
use Yiggle\Hive\Tax\Application\Admin\Message\AddTaxRateMessage;

/**
 * @internal Adds a VAT rate of the seller's country, as a message over `sulu_message_bus`.
 */
#[AsController]
final readonly class AddShopTaxRateAdminController
{
    public function __construct(
        private ShopTaxRatesDocument $document,
        private AdminCommands $commands,
        private ?TokenStorageInterface $tokenStorage = null,
    ) {
    }

    #[Route(ShopSettingsId::PATH . '/tax-rates', name: 'hive_shop_settings_tax_rates_add', methods: ['POST'])]
    #[RequiresPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $id, #[MapRequestPayload] AddTaxRateInput $input): JsonResponse
    {
        ShopSettingsId::assertKnown($id);

        $user = $this->tokenStorage?->getToken()?->getUser();
        $this->commands->send(new AddTaxRateMessage($input, $user instanceof UserInterface ? $user->getId() : null));

        return new JsonResponse($this->document->current(), Response::HTTP_CREATED);
    }
}

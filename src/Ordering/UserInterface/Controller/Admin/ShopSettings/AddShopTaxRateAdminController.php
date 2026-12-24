<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\ShopSettings;

use Sulu\Component\Security\Authentication\UserInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\Application\Admin\Shop\InvalidShopSettings;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\AdminAnswers;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;
use Yiggle\Hive\Tax\Application\Admin\Input\AddTaxRateInput;
use Yiggle\Hive\Tax\Application\Admin\Message\AddTaxRateMessage;

/**
 * @internal Adds a VAT rate of the seller's country, as a message over `sulu_message_bus`.
 */
#[AsController]
final class AddShopTaxRateAdminController
{
    use HandlesSynchronously;

    public function __construct(
        private readonly ShopTaxRatesDocument $document,
        private readonly AdminAnswers $answers,
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
        private readonly ?TokenStorageInterface $tokenStorage = null,
    ) {
        $this->messageBus = $messageBus;
    }

    #[Route(ShopSettingsId::PATH . '/tax-rates', name: 'hive_shop_settings_tax_rates_add', methods: ['POST'])]
    #[RequiresPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $id, #[MapRequestPayload] AddTaxRateInput $input, Request $request): JsonResponse
    {
        ShopSettingsId::assertKnown($id);

        $user = $this->tokenStorage?->getToken()?->getUser();
        try {
            $this->handleSynchronously(new Envelope(
                new AddTaxRateMessage($input, $user instanceof UserInterface ? $user->getId() : null),
                [new EnableFlushStamp()],
            ));
        } catch (InvalidShopSettings $exception) {
            return $this->answers->invalidSetting($exception->getMessage(), $exception->property, $request->getLocale());
        }

        return new JsonResponse($this->document->current(), Response::HTTP_CREATED);
    }
}

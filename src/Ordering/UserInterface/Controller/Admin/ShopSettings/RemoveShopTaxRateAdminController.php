<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\ShopSettings;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\Application\Admin\Shop\InvalidShopSettings;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\AdminAnswers;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;
use Yiggle\Hive\Tax\Application\Admin\Message\RemoveTaxRateMessage;
use Yiggle\Hive\Tax\Application\Admin\TaxRateNotFound;

/**
 * @internal Removes a VAT rate the administrator added, as a message over `sulu_message_bus`.
 */
#[AsController]
final class RemoveShopTaxRateAdminController
{
    use HandlesSynchronously;

    public function __construct(
        private readonly ShopTaxRatesDocument $document,
        private readonly AdminAnswers $answers,
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
    ) {
        $this->messageBus = $messageBus;
    }

    #[Route(ShopSettingsId::PATH . '/tax-rates/{rateId}', name: 'hive_shop_settings_tax_rates_remove', methods: ['DELETE'], requirements: [
        'rateId' => '\d+',
    ])]
    #[RequiresPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $id, int $rateId, Request $request): JsonResponse
    {
        ShopSettingsId::assertKnown($id);

        try {
            $this->handleSynchronously(new Envelope(new RemoveTaxRateMessage($rateId), [new EnableFlushStamp()]));
        } catch (TaxRateNotFound) {
            throw new NotFoundHttpException();
        } catch (InvalidShopSettings $exception) {
            return $this->answers->invalidSetting($exception->getMessage(), $exception->property, $request->getLocale());
        }

        return new JsonResponse($this->document->current());
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\RejectedCatalogChange;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Shop\Application\Admin\Delivery\CreateDeliveryMethodMessage;
use Yiggle\Hive\Shop\Application\Admin\Delivery\DeliveryMethodInput;
use Yiggle\Hive\Shop\Application\Admin\Delivery\DeliveryMethodNotFound;
use Yiggle\Hive\Shop\Application\Admin\Delivery\ModifyDeliveryMethodMessage;
use Yiggle\Hive\Shop\Application\Admin\Delivery\RemoveDeliveryMethodMessage;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Shop\Domain\DeliveryRate;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;
use Yiggle\Hive\Shop\Domain\Repository\DeliveryMethodRepositoryInterface;

/**
 * *Sales > Delivery*: part of setting up the shop, so it needs the permission of the shop settings.
 *
 * @internal
 */
#[AsController]
final class DeliveryMethodAdminController
{
    use HandlesSynchronously;

    private const string PATH = '/admin/api/hive/shop/delivery-methods';

    private const string CONTEXT = OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT;

    public function __construct(
        private readonly DeliveryMethodRepositoryInterface $methods,
        private readonly TranslatorInterface $translator,
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
    ) {
        $this->messageBus = $messageBus;
    }

    #[Route(self::PATH, name: 'hive_shop_delivery_methods_list', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function list(Request $request): JsonResponse
    {
        $locale = self::locale($request);
        $rows = array_map(fn (DeliveryMethod $method): array => [
            'id' => $method->getId(),
            'name' => $method->getNames()->shownIn($locale),
            'way' => $this->translator->trans('yiggle_hive.shop.delivery.way.' . $method->getWay()->value, [], 'admin', $request->getLocale()),
            'active' => $method->isActive(),
            'beforePayment' => $method->isBeforePayment(),
        ], $this->methods->all());

        return new JsonResponse([
            '_embedded' => [
                ShopAdminKeys::RESOURCE_KEY_DELIVERY => $rows,
            ],
            'total' => \count($rows),
            'page' => 1,
            'pages' => 1,
            'limit' => max(1, \count($rows)),
        ]);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_shop_delivery_methods_detail', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function detail(string $id, Request $request): JsonResponse
    {
        return new JsonResponse(self::data($this->methods->get($id) ?? throw new NotFoundHttpException(), self::locale($request)));
    }

    #[Route(self::PATH, name: 'hive_shop_delivery_methods_create', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function create(#[MapRequestPayload] DeliveryMethodInput $input, Request $request): JsonResponse
    {
        $locale = self::locale($request);

        return new JsonResponse(self::data($this->write(new CreateDeliveryMethodMessage($input, $locale)), $locale), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_shop_delivery_methods_update', methods: ['PUT'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function update(string $id, #[MapRequestPayload] DeliveryMethodInput $input, Request $request): JsonResponse
    {
        $locale = self::locale($request);

        return new JsonResponse(self::data($this->write(new ModifyDeliveryMethodMessage($id, $input, $locale)), $locale));
    }

    #[Route(self::PATH . '/{id}', name: 'hive_shop_delivery_methods_delete', methods: ['DELETE'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function delete(string $id): JsonResponse
    {
        $this->send(new RemoveDeliveryMethodMessage($id));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    private function write(object $message): DeliveryMethod
    {
        $written = $this->send($message);

        return $written instanceof DeliveryMethod ? $written : throw new \LogicException('A delivery method message returns the method.');
    }

    private function send(object $message): mixed
    {
        try {
            return $this->handleSynchronously(new Envelope($message, [new EnableFlushStamp()]));
        } catch (DeliveryMethodNotFound) {
            throw new NotFoundHttpException();
        } catch (CatalogRuleViolation $refusal) {
            throw RejectedCatalogChange::of($refusal);
        }
    }

    private static function locale(Request $request): string
    {
        $locale = $request->query->getString('locale');

        return preg_match('/^[a-z]{2,3}(?:_[A-Za-z0-9]{2,8})*$/D', $locale) === 1 ? $locale : $request->getLocale();
    }

    /**
     * @return array<string, mixed>
     */
    private static function data(DeliveryMethod $method, string $locale): array
    {
        $currency = Currency::of($method->getCurrency());

        return [
            'id' => $method->getId(),
            'name' => $method->getNames()->in($locale),
            'way' => $method->getWay()->value,
            'active' => $method->isActive(),
            'position' => $method->getPosition(),
            'taxCategory' => $method->getTaxCategory()->value ?? '',
            'currency' => $currency->code,
            'rates' => array_map(static fn (DeliveryRate $rate): array => [
                'type' => 'rate',
                'countries' => $rate->countries,
                'price' => $currency->toDecimal($rate->minor),
                'freeFrom' => $rate->freeFrom === null ? null : $currency->toDecimal($rate->freeFrom),
            ], $method->getRates()),
        ];
    }
}

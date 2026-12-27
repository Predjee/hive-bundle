<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ContentLocale;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Shop\Application\Admin\Delivery\CreateDeliveryMethodMessage;
use Yiggle\Hive\Shop\Application\Admin\Delivery\DeliveryMethodInput;
use Yiggle\Hive\Shop\Application\Admin\Delivery\DeliveryMethodRow;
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
final readonly class DeliveryMethodAdminController
{
    private const string PATH = '/admin/api/hive/shop/delivery-methods';

    private const string CONTEXT = OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT;

    public function __construct(
        private DeliveryMethodRepositoryInterface $methods,
        private DeliveryMethodRow $rows,
        private AdminCommands $commands,
    ) {
    }

    #[Route(self::PATH, name: 'hive_shop_delivery_methods_list', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function list(Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $rows = array_map(fn (DeliveryMethod $method): array => $this->rows->of($method, $locale, $request->getLocale()), $this->methods->all());

        return ListAnswer::whole(ShopAdminKeys::RESOURCE_KEY_DELIVERY, $rows);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_shop_delivery_methods_detail', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function detail(string $id, Request $request): JsonResponse
    {
        return new JsonResponse(self::data($this->methods->get($id) ?? throw new NotFoundHttpException(), ContentLocale::of($request)));
    }

    #[Route(self::PATH, name: 'hive_shop_delivery_methods_create', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function create(#[MapRequestPayload] DeliveryMethodInput $input, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);

        return new JsonResponse(self::data($this->commands->write(new CreateDeliveryMethodMessage($input, $locale), DeliveryMethod::class), $locale), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_shop_delivery_methods_update', methods: ['PUT'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function update(string $id, #[MapRequestPayload] DeliveryMethodInput $input, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);

        return new JsonResponse(self::data($this->commands->write(new ModifyDeliveryMethodMessage($id, $input, $locale), DeliveryMethod::class), $locale));
    }

    #[Route(self::PATH . '/{id}', name: 'hive_shop_delivery_methods_delete', methods: ['DELETE'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function delete(string $id): JsonResponse
    {
        $this->commands->send(new RemoveDeliveryMethodMessage($id));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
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
            'taxCategory' => $method->getTaxCategory()->value ?? ShopAdminKeys::DELIVERY_TAX_AS_GOODS,
            'shipping' => $method->getShipping()?->key() ?? ShopAdminKeys::SHIPPING_BY_HAND,
            'beforePayment' => $method->isBeforePayment(),
            'currency' => $currency->code,
            'rates' => array_map(static fn (DeliveryRate $rate): array => [
                'type' => 'rate',
                'countries' => $rate->countries,
                'price' => $currency->toDecimal($rate->minor),
                'freeFrom' => $rate->freeFrom === null ? null : $currency->toDecimal($rate->freeFrom),
                'maxWeight' => $rate->maxGrams === null ? null : $rate->maxGrams / 1000,
            ], $method->getRates()),
        ];
    }
}

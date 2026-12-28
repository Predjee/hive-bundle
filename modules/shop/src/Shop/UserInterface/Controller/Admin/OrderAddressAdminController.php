<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Intl\Countries;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shop\Application\Admin\Order\ChangeAddressMessage;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderAddress;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * Where an order goes, to correct it before it is sent.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
final readonly class OrderAddressAdminController
{
    public const string ROUTE = 'hive_shop_order_address_change';

    private const string PATH = '/admin/api/hive/shop/orders/{uuid}/address';

    public function __construct(
        private GrantedSubmissions $submissions,
        private OrderRepositoryInterface $orders,
        private TranslatorInterface $translator,
        private AdminCommands $commands,
    ) {
    }

    #[Route(self::PATH, name: 'hive_shop_order_address', methods: ['GET'])]
    public function show(string $uuid, Request $request): JsonResponse
    {
        $address = OrderAddress::of($this->orders->findBySubmission($this->submissions->get($uuid, PermissionTypes::EDIT)) ?? throw new NotFoundHttpException());
        $country = $address->country;

        return new JsonResponse([
            'name' => $address->name,
            'street' => $address->street,
            'postalCode' => $address->postalCode,
            'city' => $address->city,
            'country' => $country === null || ! Countries::exists($country) ? null : Countries::getName($country, $request->getLocale()),
        ]);
    }

    #[Route(self::PATH, name: self::ROUTE, methods: ['POST'])]
    public function change(string $uuid, Request $request): JsonResponse
    {
        $this->submissions->get($uuid, PermissionTypes::EDIT);
        $data = $request->getPayload();
        $this->commands->send(new ChangeAddressMessage($uuid, $data->getString('name'), $data->getString('street'), $data->getString('postalCode'), $data->getString('city')));

        return new JsonResponse([
            'message' => $this->translator->trans('yiggle_hive.shop.orders.moved.address', [], 'admin', $request->getLocale()),
        ]);
    }
}

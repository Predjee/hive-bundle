<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Input\BatchInput;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ListQuery;
use Yiggle\Hive\Shop\Application\Admin\Order\ShipOrderMessage;
use Yiggle\Hive\Shop\Application\Shipping\LabelledParcelsInterface;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * Sends an order with a label of its shipping service: `{units, restFollows, tellCustomer}`, all optional. And the labels to print.
 *
 * @internal
 */
#[AsController]
final readonly class ShipOrderAdminController
{
    public function __construct(
        private GrantedSubmissions $submissions,
        private OrderRepositoryInterface $orders,
        private LabelledParcelsInterface $parcels,
        private AdminCommands $commands,
        private TranslatorInterface $translator,
    ) {
    }

    #[Route('/admin/api/hive/shop/orders/{uuid}/shipped', name: 'hive_shop_order_ship', methods: ['POST'], priority: 1)]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function ship(string $uuid, Request $request): JsonResponse
    {
        $order = $this->orders->findBySubmission($this->submissions->get($uuid, PermissionTypes::EDIT)) ?? throw new NotFoundHttpException();
        $data = $request->getPayload();
        $this->commands->send(new ShipOrderMessage($order->getId(), ParcelUnits::in($data), $data->getBoolean('restFollows', true), $data->getBoolean('tellCustomer')));

        return new JsonResponse([
            'message' => $this->translator->trans('yiggle_hive.shop.orders.moved.labelled', [], 'admin', $request->getLocale()),
        ]);
    }

    /**
     * `?ids=a,b`: of the last parcel of each; an order without a label is left out.
     */
    #[Route('/admin/api/hive/shop/labels', name: 'hive_shop_labels', methods: ['GET'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function print(#[MapQueryString] ListQuery $list): Response
    {
        $orderIds = [];
        foreach (\array_slice($list->ids() ?? [], 0, BatchInput::MAX) as $uuid) {
            $orderIds[] = $this->orders->findBySubmission($this->submissions->get($uuid, PermissionTypes::VIEW))?->getId();
        }
        $labels = $this->parcels->print(array_values(array_filter($orderIds))) ?? throw new NotFoundHttpException();

        return new Response($labels->content, headers: [
            'Content-Type' => $labels->mimeType,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shop\Application\Fulfilment\GoodsLeft;
use Yiggle\Hive\Shop\Application\Fulfilment\Parcels;
use Yiggle\Hive\Shop\Application\Shipping\LabelledParcelsInterface;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * What still has to go out of an order, to choose what goes in a parcel.
 *
 * @internal
 */
#[AsController]
final readonly class OrderGoodsAdminController
{
    public function __construct(
        private GrantedSubmissions $submissions,
        private OrderRepositoryInterface $orders,
        private Parcels $parcels,
        private LabelledParcelsInterface $labels,
    ) {
    }

    #[Route('/admin/api/hive/shop/orders/{uuid}/goods', name: 'hive_shop_order_goods', methods: ['GET'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(string $uuid): JsonResponse
    {
        $order = $this->orders->findBySubmission($this->submissions->get($uuid, PermissionTypes::VIEW));

        return new JsonResponse([
            // Who makes the label, when the delivery method says so.
            'service' => $order === null ? null : $this->labels->services([$order->getId()])[$order->getId()] ?? null,
            'goods' => array_map(static fn (GoodsLeft $left): array => [
                'id' => $left->id(),
                'units' => $left->units,
                'label' => $left->line->getLabel(),
                'number' => $left->line->getArticleNumber(),
                'text' => $left->line->getCustomerText(),
            ], $order === null ? [] : $this->parcels->left($order)),
        ]);
    }
}

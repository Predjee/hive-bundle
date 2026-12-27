<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Shared\UserInterface\Admin\ListQuery;
use Yiggle\Hive\Shop\Application\Admin\Order\OrderList;
use Yiggle\Hive\Shop\Application\Admin\Order\OrderListView;
use Yiggle\Hive\Shop\Application\Admin\Order\ShopStart;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Application\Shipping\ShippingServices;
use Yiggle\Hive\Shop\Domain\Repository\ShopFormsInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * *Sales > Orders* over every checkout at once. An order is a submission, so it needs that permission, per form too.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
final readonly class OrderListAdminController
{
    public function __construct(
        private OrderList $orders,
        private ShopStart $start,
        private FormAccessInterface $formAccess,
        private ShopFormsInterface $forms,
        private ShippingServices $shipping,
        #[Autowire(param: 'yiggle_hive.shop.selling')]
        private bool $selling = true,
    ) {
    }

    #[Route('/admin/api/hive/shop/orders', name: 'hive_shop_orders_list', methods: ['GET'])]
    public function __invoke(#[MapQueryString] ListQuery $list, Request $request): JsonResponse
    {
        $view = OrderListView::tryFrom($list->chip) ?? OrderListView::All;
        $denied = $this->formAccess->deniedFormUuids(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);
        $result = $this->orders->page($view, (string) $list->search(), $denied, $list->page(), $list->limit(), $request->getLocale());

        return ListAnswer::page(ShopAdminKeys::RESOURCE_KEY_ORDERS, $result['rows'], $result['total'], $list, [
            'counts' => $result['counts'],
            'start' => $list->search() === null && array_sum(array_column($result['counts'], 'count')) === 0 ? $this->start->steps() : [],
            'productsUrl' => $this->start->productsUrl(),
            'makesLabels' => $this->shipping->exist(),
            // What an editor orders with for a customer.
            'checkout' => $this->selling ? $this->forms->idFor(CheckoutFormKind::KEY, $request->getLocale()) : null,
        ]);
    }
}

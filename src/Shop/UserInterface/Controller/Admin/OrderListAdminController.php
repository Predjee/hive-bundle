<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shop\Application\Admin\Order\OrderList;
use Yiggle\Hive\Shop\Application\Admin\Order\OrderListView;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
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
    private const int DEFAULT_LIMIT = 20;

    private const int MAX_LIMIT = 100;

    public function __construct(
        private OrderList $orders,
        private FormAccessInterface $formAccess,
    ) {
    }

    #[Route('/admin/api/hive/shop/orders', name: 'hive_shop_orders_list', methods: ['GET'])]
    public function __invoke(Request $request): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(self::MAX_LIMIT, max(1, $request->query->getInt('limit', self::DEFAULT_LIMIT)));
        $view = OrderListView::tryFrom($request->query->getString('chip')) ?? OrderListView::All;
        $denied = $this->formAccess->deniedFormUuids(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);
        $result = $this->orders->page($view, trim($request->query->getString('search')), $denied, $page, $limit, $request->getLocale());

        return new JsonResponse([
            '_embedded' => [
                ShopAdminKeys::RESOURCE_KEY_ORDERS => $result['rows'],
            ],
            'total' => $result['total'],
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / $limit)),
            'limit' => $limit,
            'counts' => $result['counts'],
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Shared\UserInterface\Admin\ListQuery;
use Yiggle\Hive\Shop\Application\Admin\Review\ModifyReviewMessage;
use Yiggle\Hive\Shop\Application\Admin\Review\RemoveReviewMessage;
use Yiggle\Hive\Shop\Application\Admin\Review\ReviewInput;
use Yiggle\Hive\Shop\Application\Admin\Review\ReviewRows;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Shop\Domain\Model\Review;
use Yiggle\Hive\Shop\Domain\Repository\ReviewRepositoryInterface;

/**
 * *Sales > Reviews*, with the rights of the shop settings. Nobody adds one here: a review comes from a customer.
 *
 * @internal
 */
#[AsController]
final readonly class ReviewAdminController
{
    private const string PATH = '/admin/api/hive/shop/reviews';

    private const string CONTEXT = OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT;

    private const int LATEST = 500;

    public function __construct(
        private ReviewRepositoryInterface $reviews,
        private ReviewRows $rows,
        private AdminCommands $commands,
    ) {
    }

    #[Route(self::PATH, name: 'hive_shop_reviews_list', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function list(#[MapQueryString] ListQuery $list, Request $request): JsonResponse
    {
        return ListAnswer::searched(ShopAdminKeys::RESOURCE_KEY_REVIEWS, $this->rows->all($this->reviews->latest(self::LATEST), $request->getLocale()), $list);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_shop_reviews_detail', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function detail(string $id, Request $request): JsonResponse
    {
        return new JsonResponse($this->rows->one($this->reviews->get($id) ?? throw new NotFoundHttpException(), $request->getLocale()));
    }

    #[Route(self::PATH . '/{id}', name: 'hive_shop_reviews_update', methods: ['PUT'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function update(string $id, #[MapRequestPayload] ReviewInput $input, Request $request): JsonResponse
    {
        return new JsonResponse($this->rows->one($this->commands->write(new ModifyReviewMessage($id, $input), Review::class), $request->getLocale()));
    }

    #[Route(self::PATH . '/{id}', name: 'hive_shop_reviews_delete', methods: ['DELETE'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function delete(string $id): JsonResponse
    {
        $this->commands->send(new RemoveReviewMessage($id));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}

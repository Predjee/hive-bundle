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
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ContentLocale;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Shop\Application\Admin\Agreement\CoveringFields;
use Yiggle\Hive\Shop\Application\Admin\Promotion\CreatePromotionMessage;
use Yiggle\Hive\Shop\Application\Admin\Promotion\ModifyPromotionMessage;
use Yiggle\Hive\Shop\Application\Admin\Promotion\PromotionInput;
use Yiggle\Hive\Shop\Application\Admin\Promotion\PromotionRow;
use Yiggle\Hive\Shop\Application\Admin\Promotion\RemovePromotionMessage;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Shop\Domain\Model\Promotion;
use Yiggle\Hive\Shop\Domain\Repository\PromotionRepositoryInterface;

/**
 * *Sales > Promotions*: part of setting up the shop, so it needs the permission of the shop settings.
 *
 * @internal
 */
#[AsController]
final readonly class PromotionAdminController
{
    private const string PATH = '/admin/api/hive/shop/promotions';

    private const string CONTEXT = OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT;

    public function __construct(
        private PromotionRepositoryInterface $promotions,
        private PromotionRow $rows,
        private AdminCommands $commands,
        private SiteClock $clock,
    ) {
    }

    #[Route(self::PATH, name: 'hive_shop_promotions_list', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function list(Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $rows = array_map(fn (Promotion $promotion): array => $this->rows->of($promotion, $locale, $request->getLocale()), $this->promotions->all());

        return ListAnswer::whole(ShopAdminKeys::RESOURCE_KEY_PROMOTIONS, $rows);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_shop_promotions_detail', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function detail(string $id, Request $request): JsonResponse
    {
        return new JsonResponse($this->data($this->promotions->get($id) ?? throw new NotFoundHttpException(), ContentLocale::of($request)));
    }

    #[Route(self::PATH, name: 'hive_shop_promotions_create', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function create(#[MapRequestPayload] PromotionInput $input, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);

        return new JsonResponse($this->data($this->commands->write(new CreatePromotionMessage($input, $locale), Promotion::class), $locale), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_shop_promotions_update', methods: ['PUT'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function update(string $id, #[MapRequestPayload] PromotionInput $input, Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);

        return new JsonResponse($this->data($this->commands->write(new ModifyPromotionMessage($id, $input, $locale), Promotion::class), $locale));
    }

    #[Route(self::PATH . '/{id}', name: 'hive_shop_promotions_delete', methods: ['DELETE'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function delete(string $id): JsonResponse
    {
        $this->commands->send(new RemovePromotionMessage($id));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * @return array<string, mixed>
     */
    private function data(Promotion $promotion, string $locale): array
    {
        return [
            'id' => $promotion->getId(),
            'name' => $promotion->getNames()->in($locale),
            'every' => $promotion->getEvery(),
            'percent' => $promotion->getPercent(),
            ...CoveringFields::of($promotion),
            'startsAt' => $this->clock->write($promotion->getStartsAt()),
            'endsAt' => $this->clock->write($promotion->getEndsAt()),
            'active' => $promotion->isActive(),
        ];
    }
}

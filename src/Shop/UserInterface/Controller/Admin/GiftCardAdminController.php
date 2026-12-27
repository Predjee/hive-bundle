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
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Shared\UserInterface\Http\SiteOrigin;
use Yiggle\Hive\Shop\Application\Admin\GiftCard\CreateGiftCardMessage;
use Yiggle\Hive\Shop\Application\Admin\GiftCard\GiftCardInput;
use Yiggle\Hive\Shop\Application\Admin\GiftCard\GiftCardRows;
use Yiggle\Hive\Shop\Application\Admin\GiftCard\ModifyGiftCardMessage;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Shop\Domain\Model\GiftCard;
use Yiggle\Hive\Shop\Domain\Repository\GiftCardRepositoryInterface;

/**
 * *Sales > Gift cards*. A code is money, so it needs the permission of the shop settings.
 *
 * @internal
 */
#[AsController]
final readonly class GiftCardAdminController
{
    private const string PATH = '/admin/api/hive/shop/gift-cards';

    private const string CONTEXT = OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT;

    public function __construct(
        private GiftCardRepositoryInterface $cards,
        private GiftCardRows $rows,
        private AdminCommands $commands,
        private SiteClock $clock,
        private SiteOrigin $site,
    ) {
    }

    #[Route(self::PATH, name: 'hive_shop_gift_cards_list', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function list(Request $request): JsonResponse
    {
        return ListAnswer::whole(ShopAdminKeys::RESOURCE_KEY_GIFT_CARDS, array_map(fn (GiftCard $card): array => $this->rows->of($card, $request->getLocale()), $this->cards->all()));
    }

    #[Route(self::PATH . '/{id}', name: 'hive_shop_gift_cards_detail', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function detail(string $id, Request $request): JsonResponse
    {
        return $this->answer($this->cards->get($id) ?? throw new NotFoundHttpException(), $request);
    }

    #[Route(self::PATH, name: 'hive_shop_gift_cards_create', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function create(#[MapRequestPayload] GiftCardInput $input, Request $request): JsonResponse
    {
        return $this->answer($this->commands->write(new CreateGiftCardMessage($input, $this->site->of($request), $request->getLocale()), GiftCard::class), $request, Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_shop_gift_cards_update', methods: ['PUT'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function update(string $id, #[MapRequestPayload] GiftCardInput $input, Request $request): JsonResponse
    {
        return $this->answer($this->commands->write(new ModifyGiftCardMessage($id, $input), GiftCard::class), $request);
    }

    private function answer(GiftCard $card, Request $request, int $status = Response::HTTP_OK): JsonResponse
    {
        $amount = $card->getAmount();

        return new JsonResponse([
            'id' => $card->getId(),
            'code' => $card->getCode(),
            'amount' => Currency::of($amount->currency)->toDecimal($amount->minor),
            'currency' => $amount->currency,
            'email' => $card->getEmail(),
            'note' => $card->getNote(),
            'validUntil' => $this->clock->write($card->getValidUntil()),
            'blocked' => $card->isBlocked(),
            'history' => $this->rows->history($card, $request->getLocale()),
        ], $status);
    }
}

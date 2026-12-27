<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Returns\Application\Admin\Message\RegisterReturnMessage;
use Yiggle\Hive\Returns\Application\CustomerOrders;
use Yiggle\Hive\Returns\Application\ReturnableGoods;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\ReturnReason;
use Yiggle\Hive\Returns\UserInterface\Admin\UnitsPerLine;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shop\Application\Fulfilment\GoodsLeft;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * A customer who called, or stands at the counter.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
final readonly class RegisterReturnAdminController
{
    private const string PATH = '/admin/api/hive/returns/orders/{uuid}';

    public function __construct(
        private GrantedSubmissions $submissions,
        private CustomerOrders $orders,
        private ReturnableGoods $goods,
        private AdminCommands $commands,
        private TranslatorInterface $translator,
    ) {
    }

    #[Route(self::PATH, name: 'hive_return_goods', methods: ['GET'])]
    public function goods(string $uuid, Request $request): JsonResponse
    {
        $this->submissions->get($uuid, PermissionTypes::EDIT);
        $order = $this->orders->of($uuid) ?? throw new NotFoundHttpException();

        return new JsonResponse([
            'goods' => array_map(static fn (GoodsLeft $left): array => [
                'id' => $left->id(),
                'units' => $left->units,
                'label' => $left->line->getLabel(),
                'number' => $left->line->getArticleNumber(),
            ], $this->goods->of($order)),
            'reasons' => array_map(fn (ReturnReason $reason): array => [
                'value' => $reason->value,
                'label' => $this->translator->trans('yiggle_hive.returns.reason.' . $reason->value, [], 'yiggle_hive', $request->getLocale()),
            ], ReturnReason::cases()),
        ]);
    }

    #[Route(self::PATH, name: 'hive_return_register', methods: ['POST'])]
    public function register(string $uuid, Request $request): JsonResponse
    {
        $this->submissions->get($uuid, PermissionTypes::EDIT);
        $data = $request->getPayload();
        $return = $this->commands->write(new RegisterReturnMessage($uuid, UnitsPerLine::in($data, 'units'), ReturnReason::tryFrom($data->getString('reason')), $data->getBoolean('tellCustomer')), CustomerReturn::class);

        return new JsonResponse([
            'message' => $this->translator->trans('yiggle_hive.returns.done.registered', [
                '%number%' => $return->getNumber(),
            ], 'admin', $request->getLocale()),
        ]);
    }
}

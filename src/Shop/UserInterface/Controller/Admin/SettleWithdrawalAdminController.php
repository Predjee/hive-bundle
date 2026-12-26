<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shop\Application\Admin\Order\SettleWithdrawalMessage;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * The editor dealt with every withdrawal from an order, by a refund or an answer.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
final readonly class SettleWithdrawalAdminController
{
    public const string ROUTE = 'hive_shop_withdrawal_settle';

    public function __construct(
        private GrantedSubmissions $submissions,
        private TranslatorInterface $translator,
        private AdminCommands $commands,
    ) {
    }

    #[Route('/admin/api/hive/shop/orders/{uuid}/settle-withdrawal', name: self::ROUTE, methods: ['POST'])]
    public function __invoke(string $uuid, Request $request): JsonResponse
    {
        $this->submissions->get($uuid, PermissionTypes::EDIT);
        $this->commands->send(new SettleWithdrawalMessage($uuid));

        return new JsonResponse([
            'message' => $this->translator->trans('yiggle_hive.shop.withdrawal.settled', [], 'admin', $request->getLocale()),
        ]);
    }
}

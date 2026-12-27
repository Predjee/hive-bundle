<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\Handover;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\Message\RetryHandoverMessage;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\AdminAnswers;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\GrantedOrders;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * @internal
 */
#[AsController]
final readonly class RetryHandoverAdminController
{
    public function __construct(
        private GrantedOrders $orders,
        private AdminAnswers $answers,
        private AdminCommands $commands,
    ) {
    }

    #[Route('/admin/api/hive/submissions/{uuid}/handovers/{handover}', name: OrderingAdminKeys::HANDOVER_ROUTE, methods: ['POST'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $uuid, string $handover, Request $request): JsonResponse
    {
        $order = $this->orders->forSubmissionEditor($uuid);
        $this->commands->send(new RetryHandoverMessage($order->getId(), $handover));

        return $this->answers->message('yiggle_hive.commerce.handover.trying', [], $request->getLocale());
    }
}

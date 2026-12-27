<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\OfflinePayment;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\Message\UndoOfflinePaymentMessage;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\AdminAnswers;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\GrantedOrders;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * @internal Undoes the last offline payment.
 */
#[AsController]
final readonly class UndoOfflinePaymentAdminController
{
    public function __construct(
        private GrantedOrders $orders,
        private AdminAnswers $answers,
        private AdminCommands $commands,
    ) {
    }

    #[Route(OfflinePaymentOptionsAdminController::PATH . '/undo', name: 'hive_offline_payment_undo', methods: ['POST'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $uuid, Request $request): JsonResponse
    {
        $this->orders->forSubmissionEditor($uuid);
        $locale = $request->getLocale();

        $this->commands->send(new UndoOfflinePaymentMessage($uuid));

        return $this->answers->message('yiggle_hive.commerce.offline_payment.undone', [], $locale);
    }
}

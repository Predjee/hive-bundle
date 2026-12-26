<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\OfflinePayment;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\Input\PayBackOverpaymentInput;
use Yiggle\Hive\Ordering\Application\Admin\Message\PayBackOverpaymentMessage;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\AdminAnswers;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\GrantedOrders;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * @internal Records money paid back to a customer who paid too much.
 */
#[AsController]
final readonly class PayBackOverpaymentAdminController
{
    public function __construct(
        private GrantedOrders $orders,
        private AdminAnswers $answers,
        private AdminCommands $commands,
    ) {
    }

    #[Route(OfflinePaymentOptionsAdminController::PATH . '/pay-back', name: 'hive_offline_payment_pay_back', methods: ['POST'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $uuid, #[MapRequestPayload] PayBackOverpaymentInput $input, Request $request): JsonResponse
    {
        $order = $this->orders->forSubmissionEditor($uuid);
        $amount = (int) $input->amount;
        $locale = $request->getLocale();

        $this->commands->send(new PayBackOverpaymentMessage($uuid, $amount, $input->day()));

        return $this->answers->message('yiggle_hive.commerce.offline_payment.paid_back', [
            '%amount%' => $this->answers->amount($amount, $order->getCurrency(), $locale),
        ], $locale);
    }
}

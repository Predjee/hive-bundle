<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\OfflinePayment;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\Input\SettlePaymentDifferenceInput;
use Yiggle\Hive\Ordering\Application\Admin\Message\SettlePaymentDifferenceMessage;
use Yiggle\Hive\Ordering\Domain\Model\ReceivedPayment;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\AdminAnswers;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\GrantedOrders;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * @internal Settles what is left between the payments and the total, with a reason.
 */
#[AsController]
final readonly class SettlePaymentDifferenceAdminController
{
    public function __construct(
        private GrantedOrders $orders,
        private AdminAnswers $answers,
        private AdminCommands $commands,
    ) {
    }

    #[Route(OfflinePaymentOptionsAdminController::PATH . '/difference', name: 'hive_offline_payment_difference', methods: ['POST'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $uuid, #[MapRequestPayload] SettlePaymentDifferenceInput $input, Request $request): JsonResponse
    {
        $order = $this->orders->forSubmissionEditor($uuid);
        $locale = $request->getLocale();

        $payment = $this->commands->send(new SettlePaymentDifferenceMessage($uuid, $input->reason, $input->day()));

        return $this->answers->message('yiggle_hive.commerce.offline_payment.settled', [
            '%amount%' => $this->answers->amount($payment instanceof ReceivedPayment ? $payment->getAmountMinor() : 0, $order->getCurrency(), $locale),
        ], $locale);
    }
}

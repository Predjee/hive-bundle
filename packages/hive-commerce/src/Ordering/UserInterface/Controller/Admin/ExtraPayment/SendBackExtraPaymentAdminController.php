<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\ExtraPayment;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\Input\SendBackExtraPaymentInput;
use Yiggle\Hive\Ordering\Application\Admin\Message\RefundExtraPaymentMessage;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\AdminAnswers;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\GrantedOrders;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * @internal Sends an extra payment back as a message over `sulu_message_bus`.
 */
#[AsController]
final readonly class SendBackExtraPaymentAdminController
{
    public function __construct(
        private GrantedOrders $orders,
        private AdminAnswers $answers,
        private AdminCommands $commands,
    ) {
    }

    #[Route(ExtraPaymentOptionsAdminController::PATH, name: OrderingAdminKeys::EXTRA_PAYMENT_ROUTE, methods: ['POST'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $uuid, string $paymentId, #[MapRequestPayload] SendBackExtraPaymentInput $input, Request $request): JsonResponse
    {
        $this->orders->paymentSubmission($uuid);
        $key = $input->idempotencyKey;
        $locale = $request->getLocale();

        $refund = $this->commands->write(new RefundExtraPaymentMessage($uuid, $paymentId, $key), Refund::class);

        return new JsonResponse([
            'status' => $refund->getStatus()->value,
            'message' => $this->answers->trans('yiggle_hive.commerce.extra_payment.dialog.' . ($refund->getStatus() === RefundStatus::Refunded ? 'done' : 'on_its_way'), [
                '%amount%' => $this->answers->amount($refund->getAmountMinor(), $refund->getAmount()->currency, $locale),
            ], $locale),
        ]);
    }
}

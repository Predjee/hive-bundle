<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\ExtraPayment;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\Message\RefundExtraPaymentMessage;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\Application\Refund\RefundNotPossible;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\AdminAnswers;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\GrantedOrders;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\Refund\RefundAdminController;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * @internal Sends an extra payment back as a message over `sulu_message_bus`.
 */
#[AsController]
final class SendBackExtraPaymentAdminController
{
    use HandlesSynchronously;

    public function __construct(
        private readonly GrantedOrders $orders,
        private readonly AdminAnswers $answers,
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
    ) {
        $this->messageBus = $messageBus;
    }

    #[Route(ExtraPaymentOptionsAdminController::PATH, name: OrderingAdminKeys::EXTRA_PAYMENT_ROUTE, methods: ['POST'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    #[RequiresPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $uuid, string $paymentId, Request $request): JsonResponse
    {
        $this->orders->paymentSubmission($uuid);
        $key = $request->toArray()['idempotencyKey'] ?? null;
        if (! \is_string($key) || preg_match(RefundAdminController::KEY_PATTERN, $key) !== 1) {
            return AdminAnswers::badRequest('A refund needs an idempotency key of letters, digits and dashes.');
        }
        $locale = $request->getLocale();

        try {
            $refund = $this->handleSynchronously(new Envelope(new RefundExtraPaymentMessage($uuid, $paymentId, $key), [new EnableFlushStamp()]));
        } catch (RefundNotPossible $exception) {
            return $this->answers->refused($exception->getMessage(), $locale);
        }
        if (! $refund instanceof Refund) {
            throw new \LogicException(\sprintf('"%s" must be handled synchronously and return the refund.', RefundExtraPaymentMessage::class));
        }

        return new JsonResponse([
            'status' => $refund->getStatus()->value,
            'message' => $this->answers->trans('yiggle_hive.commerce.extra_payment.dialog.' . ($refund->getStatus() === RefundStatus::Refunded ? 'done' : 'on_its_way'), [
                '%amount%' => $this->answers->amount($refund->getAmountMinor(), $refund->getAmount()->currency, $locale),
            ], $locale),
        ]);
    }
}

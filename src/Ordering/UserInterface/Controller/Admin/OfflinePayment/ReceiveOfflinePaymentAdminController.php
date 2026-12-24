<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\OfflinePayment;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Notification\Application\Mail\Confirmation\ConfirmationResender;
use Yiggle\Hive\Ordering\Application\Admin\Message\ReceiveOfflinePaymentMessage;
use Yiggle\Hive\Ordering\Application\OfflinePayment\OfflinePaymentNotPossible;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ordering\Domain\Model\ReceivedPayment;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\AdminAnswers;
use Yiggle\Hive\Ordering\UserInterface\Controller\Admin\GrantedOrders;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Check\HandlesSynchronously;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * @internal Marks an order paid, or partly paid, as a message over `sulu_message_bus`.
 */
#[AsController]
final class ReceiveOfflinePaymentAdminController
{
    use HandlesSynchronously;

    public function __construct(
        private readonly GrantedOrders $orders,
        private readonly AdminAnswers $answers,
        private readonly InvoiceOnPayment $invoices,
        private readonly ConfirmationResender $confirmations,
        #[Autowire(service: 'sulu_message_bus')]
        MessageBusInterface $messageBus,
    ) {
        $this->messageBus = $messageBus;
    }

    #[Route(OfflinePaymentOptionsAdminController::PATH, name: 'hive_offline_payment', methods: ['POST'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $uuid, Request $request): JsonResponse
    {
        $order = $this->orders->forSubmissionEditor($uuid);
        $payload = $request->toArray();
        $day = PaymentDay::from($payload, 'receivedOn');
        $amount = $payload['amount'] ?? null;
        $sendInvoice = $payload['sendInvoice'] ?? false;
        if ($day === null || ($amount !== null && ! \is_int($amount)) || ! \is_bool($sendInvoice)) {
            return AdminAnswers::badRequest('receivedOn must be a date as YYYY-MM-DD, amount an integer in cents or absent, sendInvoice true or false.');
        }

        try {
            $payment = $this->handleSynchronously(new Envelope(new ReceiveOfflinePaymentMessage($uuid, $day, $amount), [new EnableFlushStamp()]));
        } catch (OfflinePaymentNotPossible $exception) {
            return $this->answers->refused($exception->getMessage(), $request->getLocale());
        }

        return new JsonResponse([
            'message' => implode(' ', $this->messages($order, $payment, $sendInvoice, $request->getLocale())),
        ]);
    }

    /**
     * @return list<string>
     */
    private function messages(OrderInterface $order, mixed $payment, bool $sendInvoice, string $locale): array
    {
        $received = $payment instanceof ReceivedPayment ? $payment->getAmountMinor() : 0;
        if ($order->getState() !== OrderState::Paid) {
            return [$this->answers->trans('yiggle_hive.commerce.offline_payment.received', [
                '%amount%' => $this->answers->amount($received, $order->getCurrency(), $locale),
                '%open%' => $this->answers->amount($order->getOpenAmount()->minor, $order->getCurrency(), $locale),
            ], $locale)];
        }

        $messages = [$this->answers->trans('yiggle_hive.commerce.offline_payment.done', [
            '%amount%' => $this->answers->amount($order->getTotal()->minor, $order->getCurrency(), $locale),
        ], $locale)];
        if ($payment instanceof ReceivedPayment && $sendInvoice && $this->invoices->sends($order)) {
            $result = $this->confirmations->resend($order->getSubmission());
            $messages[] = $this->answers->trans('yiggle_hive.submission.inbox.resend.' . $result->value, [], $locale);
        }

        return $messages;
    }
}

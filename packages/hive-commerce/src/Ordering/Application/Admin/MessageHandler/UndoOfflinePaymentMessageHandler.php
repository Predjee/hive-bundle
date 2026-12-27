<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Ordering\Application\Admin\Message\UndoOfflinePaymentMessage;
use Yiggle\Hive\Ordering\Application\Admin\OrderingActivity;
use Yiggle\Hive\Ordering\Application\Admin\OrderingActivityLogInterface;
use Yiggle\Hive\Ordering\Application\OfflinePayment\OfflineOrders;
use Yiggle\Hive\Ordering\Application\OfflinePayment\OfflinePaymentNotPossible;
use Yiggle\Hive\Ordering\Application\OfflinePayment\OfflinePayments;

/**
 * The caller checked the permissions and the access to the form.
 *
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class UndoOfflinePaymentMessageHandler
{
    public function __construct(
        private OfflineOrders $orders,
        private OfflinePayments $offlinePayments,
        private OrderingActivityLogInterface $activityLog,
    ) {
    }

    /**
     * @return bool whether a payment was taken back
     *
     * @throws OfflinePaymentNotPossible
     */
    public function __invoke(UndoOfflinePaymentMessage $message): bool
    {
        $payment = $this->offlinePayments->undo($this->orders->ofSubmission($message->submissionUuid));
        if ($payment !== null) {
            $this->activityLog->record(OrderingActivity::paymentReceiptUndone($payment));
        }

        return $payment !== null;
    }
}

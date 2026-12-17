<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Ordering\Application\Admin\Message\SettlePaymentDifferenceMessage;
use Yiggle\Hive\Ordering\Application\Admin\OrderingActivity;
use Yiggle\Hive\Ordering\Application\Admin\OrderingActivityLogInterface;
use Yiggle\Hive\Ordering\Application\OfflinePayment\OfflineOrders;
use Yiggle\Hive\Ordering\Application\OfflinePayment\OfflinePaymentNotPossible;
use Yiggle\Hive\Ordering\Application\OfflinePayment\OfflinePayments;
use Yiggle\Hive\Ordering\Domain\Model\ReceivedPayment;

/**
 * The caller checked the permissions and the access to the form.
 *
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class SettlePaymentDifferenceMessageHandler
{
    public function __construct(
        private OfflineOrders $orders,
        private OfflinePayments $offlinePayments,
        private OrderingActivityLogInterface $activityLog,
    ) {
    }

    /**
     * @throws OfflinePaymentNotPossible
     */
    public function __invoke(SettlePaymentDifferenceMessage $message): ReceivedPayment
    {
        $payment = $this->offlinePayments->settleDifference($this->orders->ofSubmission($message->submissionUuid), $message->reason, $message->settledOn);
        $this->activityLog->record(OrderingActivity::paymentRecorded($payment));

        return $payment;
    }
}

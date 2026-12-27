<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application\Prepaid;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Ordering\Application\Refund\RefundShare;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundedEvent;
use Yiggle\Hive\Ordering\Domain\Repository\RefundRepositoryInterface;

/**
 * What of a refund did not go back to the customer's bank goes back to where it came from, such as their gift card.
 *
 * @internal
 */
final readonly class GiveBackPrepaid
{
    public function __construct(
        private PrepaidMoney $prepaid,
        private RefundRepositoryInterface $refunds,
    ) {
    }

    #[AsEventListener]
    public function refunded(OrderRefundedEvent $event): void
    {
        $refund = $event->refund;
        $rest = $refund->getAmountMinor() - RefundShare::ofPayment($refund, $this->refunds->forOrder($event->order));
        if ($rest > 0) {
            $this->prepaid->giveBack($event->order->getSubmission(), $rest, $refund->getId());
        }
    }
}

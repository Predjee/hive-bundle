<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Handover;

use Yiggle\Hive\Notification\Application\Mail\Port\CustomerMailerInterface;
use Yiggle\Hive\Ordering\Application\Connection\OutgoingBuyer;
use Yiggle\Hive\Ordering\Application\Connection\OutgoingOrder;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Ordering\Domain\Repository\RefundRepositoryInterface;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * An order with what a system outside needs beside it. A buyer in the seller's own country has none stored.
 *
 * @internal
 */
final readonly class OutgoingOrders
{
    public function __construct(
        private RefundRepositoryInterface $refunds,
        private CustomerMailerInterface $customers,
        private ShopSettingsRepositoryInterface $shop,
    ) {
    }

    public function of(Order $order): OutgoingOrder
    {
        $billing = $order->getBilling();

        return new OutgoingOrder(
            $order,
            new OutgoingBuyer(
                $billing->name,
                $this->customers->customerAddress($order->getSubmission()),
                $billing->street,
                $billing->postalCode,
                $billing->city,
                $order->getCustomer()->country ?? $this->shop->find()?->business()->country(),
            ),
            new Money($this->refundedMinor($order), $order->getCurrency()),
        );
    }

    /**
     * Money that never belonged to the order, such as a second payment, is no refund of it.
     */
    private function refundedMinor(Order $order): int
    {
        $made = array_filter($this->refunds->forOrder($order), static fn (RefundInterface $refund): bool => $refund->getStatus() === RefundStatus::Refunded && ! $refund->isOfExtraPayment());

        return array_sum(array_map(static fn (RefundInterface $refund): int => $refund->getAmountMinor(), $made));
    }
}

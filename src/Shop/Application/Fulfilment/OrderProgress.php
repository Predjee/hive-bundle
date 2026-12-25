<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * Whether goods have to go out for an order, which its payment decides.
 *
 * @internal
 */
final readonly class OrderProgress
{
    /**
     * Nothing has to be sent any more. A paid order that is cancelled stays paid until the money went back.
     */
    public static function hasEnded(OrderInterface $order): bool
    {
        return self::isCancelled($order) || \in_array($order->getState(), [OrderState::Refunded, OrderState::ChargedBack], true);
    }

    public static function isCancelled(OrderInterface $order): bool
    {
        return $order->getState() === OrderState::Cancelled || $order->getSubmission()->getStatus() === SubmissionStatus::Cancelled;
    }

    /**
     * It is paid, costs nothing, or may go out before the money of a transfer is in.
     */
    public static function mayGoOut(OrderInterface $order, ?Fulfilment $fulfilment): bool
    {
        return match ($order->getState()) {
            OrderState::Paid, OrderState::PartiallyRefunded => ! self::isCancelled($order),
            OrderState::Placed => ! self::isCancelled($order) && ($order->getTotal()->minor === 0 || ($fulfilment?->isBeforePayment() === true && $order->getPaymentMethod() === OrderPaymentMethod::Offline)),
            default => false,
        };
    }
}

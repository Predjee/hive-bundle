<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * An order nothing has to be sent for any more. A paid one that is cancelled stays paid until the money went back.
 *
 * @internal
 */
final readonly class EndedOrder
{
    public static function is(OrderInterface $order): bool
    {
        return self::isCancelled($order) || \in_array($order->getState(), [OrderState::Refunded, OrderState::ChargedBack], true);
    }

    public static function isCancelled(OrderInterface $order): bool
    {
        return $order->getState() === OrderState::Cancelled || $order->getSubmission()->getStatus() === SubmissionStatus::Cancelled;
    }
}

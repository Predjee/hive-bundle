<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Refund;

use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;

/**
 * An order can be paid in part with money from before, such as a gift card. What was paid online goes back first, at the provider; the rest goes back
 * to where it came from.
 *
 * @internal
 */
final class RefundShare
{
    /**
     * What of the refund goes through the payment provider.
     *
     * @param list<RefundInterface> $refunds of the order
     */
    public static function ofPayment(RefundInterface $refund, array $refunds): int
    {
        if ($refund->isOfExtraPayment()) {
            return $refund->getAmountMinor();
        }
        $before = array_sum(array_map(
            static fn (RefundInterface $other): int => $other->getAmountMinor(),
            array_filter($refunds, static fn (RefundInterface $other): bool => ! $other->isOfExtraPayment() && $other->getStatus() !== RefundStatus::Failed && $other->getSequence() < $refund->getSequence()),
        ));

        return self::upTo($refund->getPayment()->getAmountMinor(), $before, $refund->getAmountMinor());
    }

    /**
     * @param int $paid   online
     * @param int $before refunded of the order already
     */
    public static function upTo(int $paid, int $before, int $refunded): int
    {
        return min($before + $refunded, $paid) - min($before, $paid);
    }
}

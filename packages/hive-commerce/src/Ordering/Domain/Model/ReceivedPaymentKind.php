<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

/**
 * @internal
 */
enum ReceivedPaymentKind: string
{
    case Received = 'received';

    /**
     * Money a customer paid too much and got back.
     */
    case PaidBack = 'paid_back';

    /**
     * A short remainder, such as bank charges, the seller accepts as paid; VAT stays as invoiced.
     */
    case Difference = 'difference';

    /**
     * How much of the order the amount settles.
     */
    public function settles(int $amountMinor): int
    {
        return $this === self::PaidBack ? -$amountMinor : $amountMinor;
    }
}

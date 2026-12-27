<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

/**
 * What happened with money on a gift card.
 *
 * @internal
 */
enum GiftCardMove: string
{
    /**
     * Kept for an order that is being paid.
     */
    case Held = 'held';
    case Used = 'used';
    /**
     * Was held, but the order was not paid.
     */
    case Released = 'released';
    /**
     * Came back with a refund.
     */
    case Returned = 'returned';

    /**
     * What it does to the balance.
     */
    public function of(int $minor): int
    {
        return match ($this) {
            self::Held, self::Used => -$minor,
            self::Released => 0,
            self::Returned => $minor,
        };
    }
}

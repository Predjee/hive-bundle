<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Domain;

/**
 * @api
 */
enum ReturnState: string
{
    /**
     * The goods are on their way back.
     */
    case Announced = 'announced';

    /**
     * They are in; the customer waits for the money.
     */
    case Received = 'received';

    case Settled = 'settled';

    /**
     * The customer keeps them, or they never came.
     */
    case Cancelled = 'cancelled';

    public function isOpen(): bool
    {
        return $this === self::Announced || $this === self::Received;
    }
}

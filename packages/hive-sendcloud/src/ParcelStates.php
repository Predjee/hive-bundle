<?php

declare(strict_types=1);

namespace Yiggle\HiveSendcloud;

use Yiggle\Hive\Shop\Domain\ParcelState;

/**
 * What the statuses of Sendcloud come down to for a customer. They are told in English, whatever the account speaks.
 *
 * @internal
 */
final class ParcelStates
{
    private const array DELIVERED = ['delivered', 'shipment collected by customer'];

    private const array AT_PICKUP_POINT = ['awaiting customer pickup'];

    private const array PROBLEM = ['address invalid', 'announcement failed', 'error collecting', 'exception', 'refused by recipient', 'returned to sender', 'unable to deliver', 'delivery attempt failed'];

    /**
     * The carrier does not have it yet, or it is called off.
     */
    private const array NO_NEWS = ['ready to send', 'announced', 'announced: not collected', 'being announced', 'no label', 'cancellation requested', 'cancelled', 'cancelled upstream', 'submitting cancellation request'];

    private function __construct()
    {
    }

    /**
     * Null when it is no news for anybody.
     */
    public static function of(string $status): ?ParcelState
    {
        $status = strtolower(trim($status));

        return match (true) {
            $status === '', \in_array($status, self::NO_NEWS, true) => null,
            \in_array($status, self::DELIVERED, true) => ParcelState::Delivered,
            \in_array($status, self::AT_PICKUP_POINT, true) => ParcelState::AtPickupPoint,
            \in_array($status, self::PROBLEM, true) => ParcelState::Problem,
            default => ParcelState::Underway,
        };
    }
}

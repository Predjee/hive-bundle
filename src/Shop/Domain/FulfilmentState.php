<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

/**
 * Whether the customer has the goods. Payment is another matter, so an order can be sent before it is paid.
 *
 * @internal
 */
enum FulfilmentState: string
{
    /**
     * To send, or to get ready for the customer.
     */
    case Open = 'open';
    case Sent = 'sent';
    case Ready = 'ready';
    case PickedUp = 'picked_up';

    /**
     * What an editor can do next.
     *
     * @return list<self>
     */
    public function next(DeliveryWay $way): array
    {
        return match (true) {
            $this === self::Open && $way === DeliveryWay::Send => [self::Sent],
            $this === self::Open => [self::Ready, self::PickedUp],
            $this === self::Ready => [self::PickedUp, self::Open],
            default => [self::Open],
        };
    }

    /**
     * @return list<string>
     */
    public static function done(): array
    {
        return [self::Sent->value, self::PickedUp->value];
    }
}

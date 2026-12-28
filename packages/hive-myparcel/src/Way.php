<?php

declare(strict_types=1);

namespace Yiggle\HiveMyParcel;

/**
 * How it is sent. A digital stamp is left out on purpose: MyParcel charges one when it is made, used or not.
 *
 * @internal
 */
enum Way: string
{
    case Parcel = 'parcel';

    case Signed = 'signed';

    case Mailbox = 'mailbox';

    case Pickup = 'pickup';

    private const int PACKAGE = 1;

    private const int MAILBOX_PACKAGE = 2;

    private const int TO_PICKUP_POINT = 4;

    public function label(): string
    {
        return match ($this) {
            self::Parcel => 'parcel',
            self::Signed => 'parcel with signature',
            self::Mailbox => 'through the letterbox',
            self::Pickup => 'to a pick-up point',
        };
    }

    /**
     * @return array<string, int>
     */
    public function options(): array
    {
        return match ($this) {
            self::Parcel => [
                'package_type' => self::PACKAGE,
            ],
            self::Signed => [
                'package_type' => self::PACKAGE,
                'signature' => 1,
            ],
            self::Mailbox => [
                'package_type' => self::MAILBOX_PACKAGE,
            ],
            self::Pickup => [
                'package_type' => self::PACKAGE,
                'delivery_type' => self::TO_PICKUP_POINT,
                'signature' => 1,
            ],
        };
    }
}

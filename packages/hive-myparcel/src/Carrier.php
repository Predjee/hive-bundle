<?php

declare(strict_types=1);

namespace Yiggle\HiveMyParcel;

/**
 * Who brings the parcel. The value is its name at MyParcel.
 *
 * @internal
 */
enum Carrier: string
{
    case PostNl = 'postnl';

    case Dhl = 'dhlforyou';

    case Dpd = 'dpd';

    case Ups = 'upsstandard';

    public function id(): int
    {
        return match ($this) {
            self::PostNl => 1,
            self::Dhl => 9,
            self::Dpd => 4,
            self::Ups => 12,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::PostNl => 'PostNL',
            self::Dhl => 'DHL',
            self::Dpd => 'DPD',
            self::Ups => 'UPS',
        };
    }

    /**
     * @return list<Way>
     */
    public function ways(): array
    {
        return match ($this) {
            self::Ups => [Way::Parcel, Way::Signed],
            default => Way::cases(),
        };
    }
}

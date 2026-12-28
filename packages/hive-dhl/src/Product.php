<?php

declare(strict_types=1);

namespace Yiggle\HiveDhl;

/**
 * What DHL Paket sells. The value is its code at DHL.
 *
 * @internal
 */
enum Product: string
{
    case Paket = 'V01PAK';

    case International = 'V53WPAK';

    case Kleinpaket = 'V62KP';

    case Europaket = 'V54EPAK';

    public function label(): string
    {
        return match ($this) {
            self::Paket => 'DHL Paket',
            self::International => 'DHL Paket International',
            self::Kleinpaket => 'DHL Kleinpaket',
            self::Europaket => 'DHL Europaket',
        };
    }

    /**
     * The two digits a billing number has for it, between the account and the participation.
     */
    public function procedure(): string
    {
        return match ($this) {
            self::Paket => '01',
            self::International => '53',
            self::Kleinpaket => '62',
            self::Europaket => '54',
        };
    }
}

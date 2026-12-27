<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Time;

/**
 * @internal
 */
final readonly class ServerTimeZone implements SiteTimeZoneInterface
{
    #[\Override]
    public function timeZone(): \DateTimeZone
    {
        return new \DateTimeZone(date_default_timezone_get());
    }
}

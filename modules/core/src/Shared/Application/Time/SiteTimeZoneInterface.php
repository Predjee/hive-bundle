<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Time;

/**
 * Where the clock on the wall hangs: the time zone people mean when they type a date and expect when they read one.
 * Whoever sells has it in the business settings; without those it is the time zone PHP runs in. Alias this interface to
 * your own service to take it from elsewhere.
 *
 * @api
 */
interface SiteTimeZoneInterface
{
    public function timeZone(): \DateTimeZone;
}

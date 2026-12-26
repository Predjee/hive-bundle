<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Shared;

use Yiggle\Hive\Shared\Application\Time\SiteTimeZoneInterface;

final readonly class FixedTimeZone implements SiteTimeZoneInterface
{
    public function __construct(
        private string $name,
    ) {
    }

    #[\Override]
    public function timeZone(): \DateTimeZone
    {
        return new \DateTimeZone($this->name);
    }
}

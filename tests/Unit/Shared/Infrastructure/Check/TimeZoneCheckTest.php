<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Check;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Infrastructure\Check\TimeZoneCheck;

final class TimeZoneCheckTest extends TestCase
{
    public function testTheQueueWorksInATimeZoneSomebodyChose(): void
    {
        self::assertSame(CheckStatus::Ok, new TimeZoneCheck('Europe/Amsterdam')->check()[0]->status);
        self::assertSame(CheckStatus::Warning, new TimeZoneCheck('')->check()[0]->status);
    }
}

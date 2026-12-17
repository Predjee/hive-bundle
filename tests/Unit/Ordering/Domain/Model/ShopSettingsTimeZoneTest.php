<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Ordering\Domain\Model;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;

final class ShopSettingsTimeZoneTest extends TestCase
{
    public function testTheSellersDayFollowsTheShopsTimeZone(): void
    {
        $settings = new ShopSettings();
        $settings->changeTimeZone(new \DateTimeZone('Pacific/Auckland'));

        $day = $settings->calendarDay(new \DateTimeImmutable('2027-03-01 13:30', new \DateTimeZone('UTC')));

        self::assertSame('2027-03-02 00:00 Pacific/Auckland', $day->format('Y-m-d H:i e'));
    }

    public function testWithoutATimeZoneTheApplicationsIsUsed(): void
    {
        self::assertSame(date_default_timezone_get(), new ShopSettings()->getTimeZone()->getName());
    }
}

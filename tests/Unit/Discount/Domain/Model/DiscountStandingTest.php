<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Discount\Domain\Model;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Discount\Domain\Model\DiscountStanding;

final class DiscountStandingTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-12-24 12:00');
    }

    public function testSwitchedOffWinsOverEverythingElse(): void
    {
        self::assertSame(DiscountStanding::Off, DiscountStanding::of(false, null, $this->now->modify('-1 day'), false, $this->now));
    }

    public function testPastItsLastDayOrWithoutAUseLeftItHasEnded(): void
    {
        self::assertSame(DiscountStanding::Ended, DiscountStanding::of(true, null, $this->now->modify('-1 second'), true, $this->now));
        self::assertSame(DiscountStanding::Ended, DiscountStanding::of(true, $this->now->modify('+1 day'), null, false, $this->now));
    }

    public function testBeforeItsFirstDayItHasNotStarted(): void
    {
        self::assertSame(DiscountStanding::Scheduled, DiscountStanding::of(true, $this->now->modify('+1 second'), null, true, $this->now));
    }

    public function testOnItsLastMomentItCanStillBeUsed(): void
    {
        self::assertSame(DiscountStanding::Usable, DiscountStanding::of(true, $this->now, $this->now, true, $this->now));
        self::assertSame(DiscountStanding::Usable, DiscountStanding::of(true, null, null, true, $this->now));
    }
}

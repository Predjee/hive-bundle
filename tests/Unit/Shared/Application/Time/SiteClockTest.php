<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Application\Time;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Tests\Support\Shared\FixedTimeZone;

/**
 * On a server in UTC, as most are, for a site in Amsterdam or New York.
 */
final class SiteClockTest extends TestCase
{
    private string $server;

    #[\Override]
    protected function setUp(): void
    {
        $this->server = date_default_timezone_get();
        date_default_timezone_set('UTC');
    }

    #[\Override]
    protected function tearDown(): void
    {
        date_default_timezone_set($this->server);
    }

    public function testWhatIsEnteredIsStoredInTheZoneOfTheServerAndShownAsEntered(): void
    {
        $clock = self::at('Europe/Amsterdam');
        $summer = $clock->read('2027-07-01T18:00:00');
        $winter = $clock->read('2027-01-01T18:00:00');

        self::assertSame('2027-07-01T16:00:00+00:00', $summer?->format(\DATE_ATOM));
        self::assertSame('2027-01-01T17:00:00+00:00', $winter?->format(\DATE_ATOM));
        self::assertSame(['2027-07-01T18:00:00', '2027-01-01T18:00:00', null], [$clock->write($summer), $clock->write($winter), $clock->write(null)]);
        self::assertNull($clock->read(null));
        self::assertNull($clock->read(' '));
    }

    #[TestWith(['tomorrow'])]
    #[TestWith(['2027-13-45T00:00:00'])]
    #[TestWith([12])]
    public function testWhatIsNoDateAndTimeIsRefused(mixed $entered): void
    {
        $this->expectException(\InvalidArgumentException::class);
        self::at('Europe/Amsterdam')->read($entered);
    }

    public function testTheDayChangesAtMidnightHere(): void
    {
        self::assertSame('2027-01-01T00:00:00+00:00', self::at('Europe/Amsterdam', '2026-12-31 23:30')->today()->format(\DATE_ATOM));
        self::assertSame('2026-12-31T00:00:00+00:00', self::at('America/New_York', '2027-01-01 03:00')->today()->format(\DATE_ATOM));
    }

    public function testADayRunsFromMidnightToMidnightHereAlsoWhenTheClockChanges(): void
    {
        $clock = self::at('Europe/Amsterdam');

        self::assertSame('2027-03-27T23:00:00+00:00', $clock->startOf('2027-03-28')->format(\DATE_ATOM));
        self::assertSame('2027-03-28T22:00:00+00:00', $clock->endOf('2027-03-28')->format(\DATE_ATOM));
        self::assertSame('2027-03-28', $clock->lastDayBefore($clock->endOf('2027-03-28'))->format('Y-m-d'));
        self::assertSame('2027-03-28T00:00:00+01:00', $clock->midnight(new \DateTimeImmutable('2027-03-28'))->format(\DATE_ATOM));

        $this->expectException(\InvalidArgumentException::class);
        $clock->startOf('2027-02-30');
    }

    public function testTextShowsTheClockHere(): void
    {
        $clock = self::at('Europe/Amsterdam');
        $moment = new \DateTimeImmutable('2026-12-31 23:30');

        self::assertSame('1 januari 2027', $clock->dateText($moment, 'nl'));
        self::assertSame('1 jan 2027, 00:30', str_replace(' om ', ', ', $clock->dateTimeText($moment, 'nl')));
        self::assertSame('31 december 2026', SiteClock::dayText(new \DateTimeImmutable('2026-12-31'), 'nl'));
    }

    private static function at(string $zone, string $now = '2027-01-15 12:00'): SiteClock
    {
        return new SiteClock(new FixedTimeZone($zone), new MockClock($now, 'UTC'));
    }
}

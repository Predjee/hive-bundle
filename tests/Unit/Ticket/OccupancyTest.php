<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Ticket;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Occupancy;

final class OccupancyTest extends TestCase
{
    /**
     * @param list<array{string, string, int}> $times  from, until and how many come
     * @param list<int>                        $peaks  the most at once, for each of them
     */
    #[TestWith([[['10:00', '12:00', 3], ['11:00', '13:00', 4], ['13:00', '14:00', 5]], null, [7, 7, 5]], 'who leaves makes room for who comes')]
    #[TestWith([[['10:00', '10:15', 3], ['10:15', '10:30', 4], ['11:00', '11:15', 5]], 60, [7, 9, 9]], 'they stay longer than their time')]
    #[TestWith([[['10:00', '18:00', 2], ['11:00', '12:00', 3], ['14:00', '15:00', 4]], null, [6, 5, 6]], 'the busiest moment counts, not everybody of the day')]
    #[TestWith([[['10:00', '18:00', 2]], 30, [2]], 'nobody leaves before the end of their time')]
    public function testHowManyAreInsideAtOnce(array $times, ?int $stay, array $peaks): void
    {
        $occasion = new Occasion('Pool');
        $occasion->limitCrowd(100, $stay);
        $slots = array_map(static fn (array $time): TimeSlot => new TimeSlot($occasion, new \DateTimeImmutable('2027-06-12 ' . $time[0]), new \DateTimeImmutable('2027-06-12 ' . $time[1]), null), $times);
        $occupancy = new Occupancy($slots, array_combine(array_map(static fn (TimeSlot $slot): string => $slot->getId(), $slots), array_column($times, 2)));

        self::assertSame($peaks, array_map($occupancy->peakDuring(...), $slots));
    }

    public function testNobodyComesToWhatIsCalledOff(): void
    {
        $slot = new TimeSlot(new Occasion('Pool'), new \DateTimeImmutable('2027-06-12 10:00'), new \DateTimeImmutable('2027-06-12 11:00'), null);
        $slot->callOff(new \DateTimeImmutable());

        self::assertSame(0, new Occupancy([$slot], [
            $slot->getId() => 5,
        ])->peakDuring($slot));
    }
}

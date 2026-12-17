<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Domain\Model;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Invoicing\Domain\Model\ReminderSchedule;

final class ReminderScheduleTest extends TestCase
{
    /**
     * @return iterable<string, array{list<int>}>
     */
    public static function invalidDays(): iterable
    {
        yield 'four reminders' => [[1, 2, 3, 4]];
        yield 'on the due date' => [[0]];
        yield 'more than a year' => [[366]];
        yield 'the same day twice' => [[7, 7]];
        yield 'earlier than the one before' => [[14, 7]];
    }

    /**
     * @param list<int> $days
     */
    #[DataProvider('invalidDays')]
    public function testItRejectsDaysThatCannotBeAPlan(array $days): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ReminderSchedule($days);
    }

    public function testEachReminderIsDueOnItsDayOnce(): void
    {
        $schedule = new ReminderSchedule([7, 14, 30]);

        self::assertNull($schedule->dueReminder(6, 0));
        self::assertSame(1, $schedule->dueReminder(7, 0));
        self::assertNull($schedule->dueReminder(8, 1));
        self::assertSame(2, $schedule->dueReminder(14, 1));
        self::assertSame(3, $schedule->dueReminder(45, 2));
        self::assertNull($schedule->dueReminder(90, 3));
    }

    public function testAfterAMissedRunOnlyTheLatestDueReminderGoesOut(): void
    {
        self::assertSame(3, new ReminderSchedule([7, 14, 30])->dueReminder(31, 0));
    }

    public function testWithoutDaysNothingIsDue(): void
    {
        self::assertTrue(ReminderSchedule::none()->isEmpty());
        self::assertNull(ReminderSchedule::none()->dueReminder(100, 0));
    }
}

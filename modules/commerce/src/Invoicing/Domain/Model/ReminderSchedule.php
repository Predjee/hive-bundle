<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model;

/**
 * The days after the due date on which a form reminds an unpaid invoice; none sends no reminders.
 *
 * @internal
 */
final readonly class ReminderSchedule
{
    public const int MAX_REMINDERS = 3;

    public const int MAX_DAYS = 365;

    /**
     * @param list<int> $days
     */
    public function __construct(
        public array $days = [],
    ) {
        if (\count($days) > self::MAX_REMINDERS) {
            throw new \InvalidArgumentException(\sprintf('A form sends at most %d reminders.', self::MAX_REMINDERS));
        }
        $previous = 0;
        foreach ($days as $day) {
            if ($day <= $previous || $day > self::MAX_DAYS) {
                throw new \InvalidArgumentException(\sprintf('Reminder days are 1 to %d days after the due date, each later than the one before.', self::MAX_DAYS));
            }
            $previous = $day;
        }
    }

    public static function none(): self
    {
        return new self();
    }

    public function isEmpty(): bool
    {
        return $this->days === [];
    }

    /**
     * After a missed run only the latest reminder that is due goes out, never several at once.
     *
     * @return int|null the number of the reminder to send, from 1
     */
    public function dueReminder(int $daysOverdue, int $alreadySent): ?int
    {
        $due = 0;
        foreach ($this->days as $index => $day) {
            if ($day <= $daysOverdue) {
                $due = $index + 1;
            }
        }

        return $due > $alreadySent ? $due : null;
    }
}

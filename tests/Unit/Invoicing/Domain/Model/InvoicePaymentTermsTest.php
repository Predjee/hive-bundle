<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Domain\Model;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Invoicing\Domain\Model\InvoicePaymentTerms;
use Yiggle\Hive\Invoicing\Domain\Model\PaymentRequest;
use Yiggle\Hive\Invoicing\Domain\Model\ReminderSchedule;

final class InvoicePaymentTermsTest extends TestCase
{
    public function testItIsPastDueFromTheDayAfterItsDueDateAcrossAMonthEnd(): void
    {
        $terms = $this->terms(28);

        self::assertSame('2027-02-28', $terms->dueDate()?->format('Y-m-d'));
        self::assertFalse($terms->isPastDueOn(new \DateTimeImmutable('2027-02-28')), 'The due date itself is still in time.');
        self::assertTrue($terms->isPastDueOn(new \DateTimeImmutable('2027-03-01')));
    }

    public function testTermsWithoutARequestAskForNothing(): void
    {
        $terms = InvoicePaymentTerms::on(new \DateTimeImmutable('2027-01-31'), 5000);

        self::assertSame(0, $terms->amountDueMinor());
        self::assertNull($terms->dueDate());
        self::assertFalse($terms->isPastDueOn(new \DateTimeImmutable('2030-01-01')));
        self::assertNull($terms->withReminderDue(new \DateTimeImmutable('2030-01-01'), new ReminderSchedule([1])));
    }

    public function testItIsNoticedOverdueOnce(): void
    {
        $noticed = $this->terms(28)->withOverdueNoticed(new \DateTimeImmutable('2027-03-01 06:00'));

        self::assertInstanceOf(InvoicePaymentTerms::class, $noticed);
        self::assertNull($noticed->withOverdueNoticed(new \DateTimeImmutable('2027-03-02 06:00')), 'Told once, also on a later day.');
    }

    public function testItCountsRemindersFromItsDueDateAndNeverTwice(): void
    {
        $schedule = new ReminderSchedule([1, 14]);
        $terms = $this->terms(28);

        self::assertNull($terms->withReminderDue(new \DateTimeImmutable('2027-02-28'), $schedule), 'Not before it is past due.');
        $first = $terms->withReminderDue(new \DateTimeImmutable('2027-03-01'), $schedule);
        self::assertSame(1, $first?->remindersSent());
        self::assertSame(0, $terms->remindersSent(), 'The terms it came from are unchanged.');
        self::assertNull($first->withReminderDue(new \DateTimeImmutable('2027-03-01'), $schedule), 'A repeated run reminds no second time.');
        self::assertNull($first->withReminderDue(new \DateTimeImmutable('2027-03-13'), $schedule));
        self::assertSame(2, $first->withReminderDue(new \DateTimeImmutable('2027-03-14'), $schedule)?->remindersSent());
    }

    private function terms(int $termDays): InvoicePaymentTerms
    {
        $issued = new \DateTimeImmutable('2027-01-31');

        return InvoicePaymentTerms::on($issued, 5000, new PaymentRequest($issued, $termDays, '2027-00001'));
    }
}

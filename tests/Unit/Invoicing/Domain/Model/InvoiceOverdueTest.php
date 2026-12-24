<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Domain\Model;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\PaymentRequest;
use Yiggle\Hive\Invoicing\Domain\Model\ReminderSchedule;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;

final class InvoiceOverdueTest extends TestCase
{
    private const string PLACED = '2027-01-31 10:00';

    public function testTheSellersTimeZoneDecidesWhichDayItIs(): void
    {
        $invoice = $this->invoice($this->order(), termDays: 28);
        $instant = new \DateTimeImmutable('2027-02-28 23:30', new \DateTimeZone('UTC'));

        $amsterdam = InvoiceFixtures::completeShop();
        $amsterdam->changeTimeZone(new \DateTimeZone('Europe/Amsterdam'));
        $newYork = InvoiceFixtures::completeShop();
        $newYork->changeTimeZone(new \DateTimeZone('America/New_York'));

        self::assertTrue($invoice->isOverdueOn($amsterdam->calendarDay($instant)), 'Already March 1st in Amsterdam.');
        self::assertFalse($invoice->isOverdueOn($newYork->calendarDay($instant)), 'Still February 28th in New York.');
    }

    public function testAPartlyPaidOrderStaysOverdueUntilNothingIsOpen(): void
    {
        $order = $this->order();
        $invoice = $this->invoice($order, termDays: 14);
        $day = new \DateTimeImmutable('2027-02-20');
        $now = new \DateTimeImmutable('2027-02-20 12:00');

        $order->offlinePayments()->receive(1000, $day, $now);
        self::assertTrue($invoice->isOverdueOn($day));

        $order->offlinePayments()->receive($order->getOpenAmount()->minor, $day, $now);
        self::assertFalse($invoice->isOverdueOn($day));
    }

    public function testAShortPaymentSettledAsADifferenceIsNoLongerOverdue(): void
    {
        $order = $this->order();
        $invoice = $this->invoice($order, termDays: 14);
        $day = new \DateTimeImmutable('2027-02-20');
        $now = new \DateTimeImmutable('2027-02-20 12:00');

        $order->offlinePayments()->receive($order->getTotal()->minor - 50, $day, $now);
        $order->offlinePayments()->settle('Bank charges', $day, $now);

        self::assertFalse($invoice->isOverdueOn($day));
    }

    public function testACancelledOrderAndItsCreditNoteAreNeverOverdue(): void
    {
        $order = $this->order();
        $invoice = $this->invoice($order, termDays: 14);
        $creditNote = Invoice::creditNoteFor($invoice, InvoiceFixtures::completeShop(), InvoiceFixtures::layoutVersion(), '2027-00002', 'cancel', new \DateTimeImmutable('2027-02-20 12:00'));

        $order->cancelUnpaid(new \DateTimeImmutable('2027-02-20 12:00'));

        self::assertFalse($invoice->isOverdueOn(new \DateTimeImmutable('2027-03-31')));
        self::assertFalse($creditNote->isOverdueOn(new \DateTimeImmutable('2027-03-31')));
    }

    public function testAnInvoiceIssuedOnPaymentAsksForNothingSoItIsNeverOverdue(): void
    {
        $invoice = Invoice::forOrder($this->order(), InvoiceFixtures::completeShop(), InvoiceFixtures::layoutVersion(), '2027-00001', new \DateTimeImmutable(self::PLACED));

        self::assertFalse($invoice->isOverdueOn(new \DateTimeImmutable('2027-12-31')));
    }

    public function testItIsNoticedOverdueOnceAndNotBeforeItIsOverdue(): void
    {
        $invoice = $this->invoice($this->order(), termDays: 28);
        $now = new \DateTimeImmutable('2027-03-01 06:00');

        self::assertFalse($invoice->noticeOverdue(new \DateTimeImmutable('2027-02-28'), $now));
        self::assertTrue($invoice->noticeOverdue(new \DateTimeImmutable('2027-03-01'), $now));
        self::assertFalse($invoice->noticeOverdue(new \DateTimeImmutable('2027-03-02'), $now), 'Told once, also on a later day.');
    }

    public function testAPaidInvoiceIsNotReminded(): void
    {
        $order = $this->order();
        $invoice = $this->invoice($order, termDays: 14);
        $order->offlinePayments()->receive($order->getTotal()->minor, new \DateTimeImmutable('2027-02-20'), new \DateTimeImmutable('2027-02-20 12:00'));

        self::assertNull($invoice->remind(new \DateTimeImmutable('2027-03-31'), new ReminderSchedule([1])));
        self::assertSame(0, $invoice->getRemindersSent());
    }

    private function invoice(Order $order, int $termDays): Invoice
    {
        $issuedAt = new \DateTimeImmutable(self::PLACED);

        return Invoice::forOrder($order, InvoiceFixtures::completeShop(), InvoiceFixtures::layoutVersion(), '2027-00001', $issuedAt, new PaymentRequest($issuedAt->setTime(0, 0), $termDays, '2027-00001'));
    }

    private function order(): Order
    {
        return InvoiceFixtures::order(new Submission(new Form('form'), 'a'), placedAt: new \DateTimeImmutable(self::PLACED), paymentMethod: OrderPaymentMethod::Offline);
    }
}

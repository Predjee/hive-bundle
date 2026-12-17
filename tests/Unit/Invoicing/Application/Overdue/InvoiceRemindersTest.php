<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\Overdue;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Invoicing\Application\Overdue\InvoiceReminders;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\PaymentRequest;
use Yiggle\Hive\Invoicing\Domain\Model\ReminderSchedule;
use Yiggle\Hive\Notification\Application\Mail\Message\SendStatusMail;
use Yiggle\Hive\Ordering\Application\Shop\SellerCalendar;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryFormInvoiceSettings;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryInvoices;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;
use Yiggle\Hive\Tests\Support\Ordering\InMemoryShopSettings;
use Yiggle\Hive\Tests\Support\Shared\RecordingBus;

final class InvoiceRemindersTest extends TestCase
{
    private Form $form;

    private InMemoryInvoices $invoices;

    private InMemoryFormInvoiceSettings $settings;

    private RecordingBus $bus;

    private MockClock $clock;

    private InvoiceReminders $reminders;

    #[\Override]
    protected function setUp(): void
    {
        $this->form = new Form('form');
        $this->invoices = new InMemoryInvoices();
        $this->settings = new InMemoryFormInvoiceSettings();
        $this->bus = new RecordingBus();
        $this->clock = new MockClock('2027-03-15 06:30');
        $this->reminders = new InvoiceReminders($this->invoices, $this->settings, new SellerCalendar(new InMemoryShopSettings(), $this->clock), $this->bus);
    }

    public function testEachReminderIsQueuedOnceOnItsDay(): void
    {
        $this->settings->saveReminders($this->form, new ReminderSchedule([3, 10]));
        $invoice = $this->issue();

        self::assertSame(0, $this->reminders->send(), 'Due on the 15th, so not overdue yet.');

        $this->clock->modify('+3 days');
        self::assertSame(1, $this->reminders->send());
        self::assertSame(0, $this->reminders->send(), 'A repeated run queues nothing.');

        $this->clock->modify('+7 days');
        self::assertSame(1, $this->reminders->send());

        self::assertSame([$invoice, $invoice], $this->invoices->saved);
        self::assertEquals([
            new SendStatusMail('a', 'invoice_reminder', '1'),
            new SendStatusMail('a', 'invoice_reminder', '2'),
        ], $this->bus->dispatched);
    }

    public function testAFormWithoutReminderDaysSendsNone(): void
    {
        $this->issue();
        $this->clock->modify('+30 days');

        self::assertSame(0, $this->reminders->send());
        self::assertSame([], $this->bus->dispatched);
    }

    private function issue(): Invoice
    {
        $order = InvoiceFixtures::order(new Submission($this->form, 'a'), placedAt: new \DateTimeImmutable('2027-03-01 10:00'), paymentMethod: OrderPaymentMethod::Offline);
        $issuedAt = new \DateTimeImmutable('2027-03-01');
        $invoice = Invoice::forOrder($order, InvoiceFixtures::completeShop(), InvoiceFixtures::layoutVersion(), '2027-00001', $issuedAt, new PaymentRequest($issuedAt, 14, '2027-00001'));
        $this->invoices->issued[] = $invoice;

        return $invoice;
    }
}

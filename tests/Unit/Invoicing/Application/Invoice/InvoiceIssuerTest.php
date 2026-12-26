<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\Invoice;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceIssuer;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceNumbering;
use Yiggle\Hive\Invoicing\Application\Layout\CurrentInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Event\CreditNoteIssuedEvent;
use Yiggle\Hive\Invoicing\Domain\Event\InvoiceIssuedEvent;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Ordering\Application\Business\BusinessTimeZone;
use Yiggle\Hive\Ordering\Application\PaymentReference\Scheme\BelgianStructuredCommunication;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Ordering\Domain\Shop\InvoiceNumberFormat;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryFormInvoiceSettings;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryInvoiceLayouts;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryInvoices;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryOrdersOwedAnInvoice;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;
use Yiggle\Hive\Tests\Support\Ordering\InMemoryShopSettings;

final class InvoiceIssuerTest extends TestCase
{
    private InMemoryInvoices $invoices;

    private InMemoryOrdersOwedAnInvoice $owed;

    private ?Form $form = null;

    /**
     * @var list<object>
     */
    private array $events = [];

    public function testAPaidOrderGetsOneNumberedInvoice(): void
    {
        $order = $this->paidOrder();
        $issuer = $this->issuer($order);

        $invoice = $issuer->invoice($order);
        $again = $issuer->invoice($order);

        self::assertNotNull($invoice);
        self::assertSame('2027-00001', $invoice->getNumber());
        self::assertSame($invoice, $again);
        self::assertCount(1, $this->invoices->issued);
        self::assertCount(1, $this->events);
        self::assertInstanceOf(InvoiceIssuedEvent::class, $this->events[0]);
    }

    public function testAnOrderPaidByTransferIsInvoicedWhenPlacedAndAskedToPay(): void
    {
        $order = InvoiceFixtures::order($this->submission('placed'), paymentMethod: OrderPaymentMethod::Offline);
        $issuer = $this->issuer($order, mode: InvoiceMode::OnPlacement);

        $invoice = $issuer->invoiceOnPlacement($order);

        self::assertNotNull($invoice);
        self::assertSame(OrderState::Placed, $order->getState());
        self::assertSame($invoice->getTotalMinor(), $invoice->getAmountDueMinor());
        self::assertSame(14, $invoice->getPaymentTermDays());
        self::assertSame('2027-03-15', $invoice->getDueDate()?->format('Y-m-d'));
        self::assertSame('RF27 2027 0000 1', $invoice->getPaymentReference());
        self::assertTrue($order->owesInvoice());
    }

    public function testTheFormsPaymentTermAndTheShopsReferenceSchemeApply(): void
    {
        $shop = InvoiceFixtures::completeShop();
        $shop->changePayment($shop->payment()->withPaymentReferenceScheme(BelgianStructuredCommunication::ALIAS));
        $order = InvoiceFixtures::order($this->submission('placed'), paymentMethod: OrderPaymentMethod::Offline);

        $invoice = $this->issuer($order, $shop, InvoiceMode::OnPlacement, paymentTermDays: 30)->invoiceOnPlacement($order);

        self::assertNotNull($invoice);
        self::assertSame('2027-03-31', $invoice->getDueDate()?->format('Y-m-d'));
        self::assertSame('+++020/2700/00171+++', $invoice->getPaymentReference());
    }

    public function testTheDueDateCountsFromTheSellersDay(): void
    {
        $shop = InvoiceFixtures::completeShop();
        $shop->changeTimeZone(new \DateTimeZone('Pacific/Auckland'));
        $order = InvoiceFixtures::order($this->submission('placed'), paymentMethod: OrderPaymentMethod::Offline);

        $invoice = $this->issuer($order, $shop, InvoiceMode::OnPlacement, now: '2027-03-01 13:00 UTC')->invoiceOnPlacement($order);

        self::assertNotNull($invoice);
        self::assertSame('2027-03-02', $invoice->getIssueDate()->format('Y-m-d'));
        self::assertSame('2027-03-16', $invoice->getDueDate()?->format('Y-m-d'));
    }

    public function testTheYearInTheNumberIsTheSellersToo(): void
    {
        $shop = InvoiceFixtures::completeShop();
        $shop->changeTimeZone(new \DateTimeZone('Europe/Amsterdam'));
        $order = InvoiceFixtures::order($this->submission('placed'), paymentMethod: OrderPaymentMethod::Offline);

        $invoice = $this->issuer($order, $shop, InvoiceMode::OnPlacement, now: '2026-12-31 23:30 UTC')->invoiceOnPlacement($order);

        self::assertSame(['2027-00001', '2027-01-01'], [$invoice?->getNumber(), $invoice?->getIssueDate()->format('Y-m-d')]);
    }

    public function testAnOrderPaidOnlineWaitsForItsPaymentAndIsThenInvoicedWithNothingDue(): void
    {
        $placed = InvoiceFixtures::order($this->submission('placed'));
        self::assertNull($this->issuer($placed, mode: InvoiceMode::OnPlacement)->invoiceOnPlacement($placed));

        $order = $this->paidOrder();
        $invoice = $this->issuer($order, mode: InvoiceMode::OnPlacement)->invoice($order);

        self::assertNotNull($invoice);
        self::assertSame(0, $invoice->getAmountDueMinor());
        self::assertNull($invoice->getDueDate());
        self::assertNull($invoice->getPaymentReference());
    }

    public function testPayingAnInvoicedOrderIssuesNoSecondInvoice(): void
    {
        $order = InvoiceFixtures::order($this->submission('placed'), paymentMethod: OrderPaymentMethod::Offline);
        $issuer = $this->issuer($order, mode: InvoiceMode::OnPlacement);
        $invoice = $issuer->invoiceOnPlacement($order);

        $order->offlinePayments()->receive($order->getTotal()->minor, new \DateTimeImmutable('2027-03-05'), new \DateTimeImmutable('2027-03-05 12:00'));

        self::assertSame($invoice, $issuer->invoice($order));
        self::assertCount(1, $this->invoices->issued);
    }

    public function testNumbersFollowTheShopsFormatAndRunOn(): void
    {
        $shop = InvoiceFixtures::completeShop();
        $shop->changeInvoicing($shop->invoicing()->withNumberFormat(new InvoiceNumberFormat('INV-', false, 4)));
        $first = $this->paidOrder();
        $second = $this->paidOrder('second');
        $issuer = $this->issuer($first, $shop);

        self::assertSame('INV-0001', $issuer->invoice($first)?->getNumber());
        self::assertSame('INV-0002', $issuer->invoice($second)?->getNumber());
    }

    public function testNoInvoiceWhenTheFormSendsNone(): void
    {
        $order = $this->paidOrder();

        self::assertNull($this->issuer($order, mode: InvoiceMode::Off)->invoice($order));
        self::assertSame([], $this->invoices->issued);
        self::assertFalse($order->owesInvoice());
    }

    public function testWhileBusinessDetailsAreIncompleteThePaidOrderIsStoredAsOwedAnInvoice(): void
    {
        $order = $this->paidOrder();

        self::assertNull($this->issuer($order, new ShopSettings())->invoice($order));
        self::assertTrue($order->owesInvoice());
        self::assertSame([$order], array_values($this->owed->saved));
    }

    public function testAMissedInvoiceIsIssuedOnceDatedWhenIssuedEvenWhenTheFormNoLongerSendsOne(): void
    {
        $order = $this->paidOrder();
        $order->oweInvoice();
        $issuer = $this->issuer($order, mode: InvoiceMode::Off, now: '2027-04-02 09:00');

        $invoice = $issuer->missedInvoice($order);

        self::assertNotNull($invoice);
        self::assertSame($invoice, $issuer->missedInvoice($order));
        self::assertSame('2027-04-02', $invoice->getIssuedAt()->format('Y-m-d'));
        self::assertCount(1, $this->invoices->issued);
    }

    public function testAnOrderOwedNoInvoiceMissesNone(): void
    {
        $order = $this->paidOrder();

        self::assertNull($this->issuer($order)->missedInvoice($order));
    }

    public function testNoInvoiceForAnUnpaidOrder(): void
    {
        $order = InvoiceFixtures::order($this->submission('unpaid'));

        self::assertNull($this->issuer($order)->invoice($order));
    }

    public function testARefundGetsOneCreditNoteWithTheNextNumber(): void
    {
        $order = $this->paidOrder();
        $issuer = $this->issuer($order);
        $issuer->invoice($order);

        $credit = $issuer->creditNote($order, 'refund:payment');
        $again = $issuer->creditNote($order, 'refund:payment');

        self::assertNotNull($credit);
        self::assertSame('2027-00002', $credit->getNumber());
        self::assertSame($credit, $again);
        self::assertInstanceOf(CreditNoteIssuedEvent::class, $this->events[1]);
    }

    public function testNoCreditNoteWithoutAnInvoice(): void
    {
        $order = $this->paidOrder();

        self::assertNull($this->issuer($order)->creditNote($order, 'refund:payment'));
    }

    private function paidOrder(string $uuid = 'submission'): Order
    {
        $submission = $this->submission($uuid);
        $order = InvoiceFixtures::order($submission);
        $payment = new SubmissionPayment($submission, 2800, 'EUR', 'test');
        $payment->transitionTo(PaymentStatus::Completed);
        $order->followPayment($payment, true, new \DateTimeImmutable('2027-03-01 10:05'));

        return $order;
    }

    private function submission(string $uuid): Submission
    {
        return new Submission($this->form ??= new Form('form'), $uuid);
    }

    private function issuer(Order $order, ?ShopSettings $shop = null, InvoiceMode $mode = InvoiceMode::OnPayment, string $now = '2027-03-01 10:05', ?int $paymentTermDays = null): InvoiceIssuer
    {
        $this->invoices = new InMemoryInvoices();
        $this->owed = new InMemoryOrdersOwedAnInvoice($this->invoices);
        $events = new EventDispatcher();
        foreach ([InvoiceIssuedEvent::class, CreditNoteIssuedEvent::class] as $event) {
            $events->addListener($event, function (object $event): void {
                $this->events[] = $event;
            });
        }

        $invoiceSettings = InMemoryFormInvoiceSettings::with($order->getSubmission()->getForm(), $mode, $paymentTermDays);
        $settings = new InMemoryShopSettings($shop ?? InvoiceFixtures::completeShop());

        return new InvoiceIssuer(
            $this->invoices,
            $invoiceSettings,
            $this->owed,
            new InvoiceNumbering($this->invoices, $settings, new CurrentInvoiceLayout(new InMemoryInvoiceLayouts(), InvoiceFixtures::anyBlock(), InvoiceFixtures::houseStyle()), new SiteClock(new BusinessTimeZone($settings), new MockClock($now))),
            $events,
            InvoiceFixtures::payOnInvoice($invoiceSettings),
        );
    }
}

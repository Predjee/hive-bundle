<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\Overdue;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Invoicing\Application\Overdue\OverdueNotices;
use Yiggle\Hive\Invoicing\Domain\Event\InvoiceOverdueEvent;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\PaymentRequest;
use Yiggle\Hive\Ordering\Application\Shop\SellerCalendar;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryInvoices;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;
use Yiggle\Hive\Tests\Support\Ordering\InMemoryShopSettings;

final class OverdueNoticesTest extends TestCase
{
    /**
     * @var list<InvoiceOverdueEvent>
     */
    private array $told = [];

    private InMemoryInvoices $invoices;

    private MockClock $clock;

    private OverdueNotices $notices;

    #[\Override]
    protected function setUp(): void
    {
        $events = new EventDispatcher();
        $events->addListener(InvoiceOverdueEvent::class, function (InvoiceOverdueEvent $event): void {
            $this->told[] = $event;
        });
        $this->invoices = new InMemoryInvoices();
        $this->clock = new MockClock('2027-03-15 06:00');
        $this->notices = new OverdueNotices($this->invoices, new SellerCalendar(new InMemoryShopSettings(), $this->clock), $events, $this->clock);
    }

    public function testAnInvoiceIsToldOverdueOnceAfterItIsStored(): void
    {
        $invoice = $this->issue(dueInDays: 14);

        self::assertSame(0, $this->notices->notice(), 'The due date itself is still in time.');

        $this->clock->modify('+1 day');
        self::assertSame(1, $this->notices->notice());
        self::assertSame([$invoice], $this->invoices->saved);
        self::assertSame($invoice, $this->told[0]->invoice);

        $this->clock->modify('+1 day');
        self::assertSame(0, $this->notices->notice(), 'A later run tells it no second time.');
        self::assertCount(1, $this->told);
    }

    public function testAPaidInvoiceIsNeverToldOverdue(): void
    {
        $order = $this->issue(dueInDays: 14)->getOrder();
        self::assertNotNull($order);
        Order::of($order)->offlinePayments()->receive($order->getTotal()->minor, new \DateTimeImmutable('2027-03-10'), new \DateTimeImmutable('2027-03-10 12:00'));

        $this->clock->modify('+10 days');

        self::assertSame(0, $this->notices->notice());
        self::assertSame([], $this->told);
    }

    private function issue(int $dueInDays): Invoice
    {
        $order = InvoiceFixtures::order(new Submission(new Form('form'), 'a'), placedAt: new \DateTimeImmutable('2027-03-01 10:00'), paymentMethod: OrderPaymentMethod::Offline);
        $invoice = $this->invoiceFor($order, $dueInDays);
        $this->invoices->issued[] = $invoice;

        return $invoice;
    }

    private function invoiceFor(Order $order, int $termDays): Invoice
    {
        $issuedAt = new \DateTimeImmutable('2027-03-01');

        return Invoice::forOrder($order, InvoiceFixtures::completeShop(), InvoiceFixtures::layoutVersion(), '2027-00001', $issuedAt, new PaymentRequest($issuedAt, $termDays, '2027-00001'));
    }
}

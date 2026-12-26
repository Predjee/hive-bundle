<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\Invoice;

use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceIssuer;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceNumbering;
use Yiggle\Hive\Invoicing\Application\Invoice\MissedInvoices;
use Yiggle\Hive\Invoicing\Application\Layout\CurrentInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Ordering\Application\Refund\RefundCalculator;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Ordering\Domain\Model\RefundRequest;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryFormInvoiceSettings;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryInvoiceLayouts;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryInvoices;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryOrdersOwedAnInvoice;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;
use Yiggle\Hive\Tests\Support\Ordering\InMemoryOrders;
use Yiggle\Hive\Tests\Support\Ordering\InMemoryRefunds;
use Yiggle\Hive\Tests\Support\Ordering\InMemoryShopSettings;
use Yiggle\Hive\Tests\Support\Ordering\RefundFixtures;

final class MissedInvoicesTest extends TestCase
{
    private InMemoryInvoices $invoices;

    private InMemoryOrdersOwedAnInvoice $owed;

    private InMemoryRefunds $refunds;

    private InMemoryShopSettings $shop;

    private InvoiceIssuer $issuer;

    private MissedInvoices $missed;

    public function testAnOrderPaidWhileADetailWasMissingGetsItsInvoiceOnceTheDetailIsFilledIn(): void
    {
        [$order] = $this->paidWhileADetailIsMissing();

        self::assertSame(1, $this->missed->count());

        $this->shop->add(InvoiceFixtures::completeShop());

        self::assertSame(1, $this->missed->issue());
        self::assertSame(0, $this->missed->count());
        self::assertSame([InvoiceType::Invoice], $this->typesOf($order));
    }

    public function testIssuingTwiceGivesOneInvoice(): void
    {
        [$order] = $this->paidWhileADetailIsMissing();
        $this->shop->add(InvoiceFixtures::completeShop());

        $this->missed->issue();

        self::assertSame(0, $this->missed->issue());
        self::assertCount(1, $this->invoices->forOrder($order));
    }

    public function testNothingIsIssuedWhileADetailIsStillMissing(): void
    {
        $this->paidWhileADetailIsMissing();

        self::assertSame(0, $this->missed->issue());
        self::assertSame(1, $this->missed->count());
    }

    public function testTheCreditNotesOfRefundsMadeSinceFollowTheInvoice(): void
    {
        [$order, $payment] = $this->paidWhileADetailIsMissing();
        $refund = $this->settledRefund($order, $payment, RefundStatus::Refunded);
        $this->settledRefund($order, $payment, RefundStatus::Failed);
        $this->shop->add(InvoiceFixtures::completeShop());

        $this->missed->issue();
        $this->missed->issue();

        self::assertSame([InvoiceType::Invoice, InvoiceType::CreditNote], $this->typesOf($order));
        self::assertSame($refund->creditNoteKey(), $this->invoices->forOrder($order)[1]->getIssueKey());
        self::assertSame(-1900, $this->invoices->forOrder($order)[1]->getTotalMinor());
    }

    /**
     * @return array{Order, SubmissionPayment}
     */
    private function paidWhileADetailIsMissing(): array
    {
        [$order, $payment] = RefundFixtures::paidOrder();
        $this->invoices = new InMemoryInvoices();
        $this->owed = new InMemoryOrdersOwedAnInvoice($this->invoices);
        $this->refunds = new InMemoryRefunds();
        $this->shop = new InMemoryShopSettings(new ShopSettings());
        $invoiceSettings = InMemoryFormInvoiceSettings::with($order->getSubmission()->getForm(), InvoiceMode::OnPayment);
        $this->issuer = new InvoiceIssuer(
            $this->invoices,
            $invoiceSettings,
            $this->owed,
            new InvoiceNumbering($this->invoices, $this->shop, new CurrentInvoiceLayout(new InMemoryInvoiceLayouts(), InvoiceFixtures::anyBlock(), InvoiceFixtures::houseStyle()), new SiteClock(clock: new MockClock('2027-04-02 09:00'))),
            new EventDispatcher(),
            InvoiceFixtures::payOnInvoice($invoiceSettings),
        );
        $this->missed = new MissedInvoices($this->owed, $this->issuer, $this->refunds, new NullLogger(), new InMemoryOrders());

        self::assertNull($this->issuer->invoice($order));

        return [$order, $payment];
    }

    private function settledRefund(Order $order, SubmissionPayment $payment, RefundStatus $status): Refund
    {
        $plan = RefundCalculator::plan($order, [], [
            RefundFixtures::TICKETS => 1,
            RefundFixtures::BOOK => 1,
        ]);
        $refund = new Refund($order, $payment, \count($this->refunds->refunds) + 1, new RefundRequest('dialog-' . $status->value, new \DateTimeImmutable('2027-03-05')), $plan->amount->minor, $plan->lines);
        $refund->follow($status, null, new \DateTimeImmutable('2027-03-05'));
        $this->refunds->refunds[] = $refund;
        if ($status === RefundStatus::Refunded) {
            $order->followRefunds($refund->getAmountMinor(), new \DateTimeImmutable('2027-03-05'));
        }

        return $refund;
    }

    /**
     * @return list<InvoiceType>
     */
    private function typesOf(Order $order): array
    {
        return array_map(static fn (InvoiceInterface $invoice): InvoiceType => $invoice->getType(), $this->invoices->forOrder($order));
    }
}

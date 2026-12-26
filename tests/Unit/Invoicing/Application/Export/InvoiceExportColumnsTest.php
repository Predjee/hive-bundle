<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\Export;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Invoicing\Application\Export\InvoiceExportColumns;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\PaymentRequest;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryInvoices;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;

final class InvoiceExportColumnsTest extends TestCase
{
    private const string INVOICE = 'yiggle_hive.commerce.csv.invoice_number';

    private const string CREDIT_NOTE = 'yiggle_hive.commerce.csv.credit_note_number';

    private const string DUE_DATE = 'yiggle_hive.commerce.csv.due_date';

    private const string REFERENCE = 'yiggle_hive.commerce.csv.payment_reference';

    private const string OPEN = 'yiggle_hive.commerce.csv.amount_open';

    private InMemoryInvoices $invoices;

    private Form $form;

    #[\Override]
    protected function setUp(): void
    {
        $this->invoices = new InMemoryInvoices();
        $this->form = new Form('form');
    }

    public function testFormsWithoutInvoicesGetNoColumns(): void
    {
        self::assertSame([], $this->columns()->headers($this->form));
        self::assertSame([], $this->columns()->cells($this->form, [$this->submission('a')]));
    }

    public function testEachSubmissionGetsItsInvoiceAndCreditNoteNumbers(): void
    {
        $paid = $this->submission('paid');
        $refunded = $this->submission('refunded');
        $open = $this->submission('open');
        $this->issue($paid, '2027-00001');
        $this->creditNote($this->issue($refunded, '2027-00002'), '2027-00003');

        $columns = $this->columns();

        self::assertSame([self::INVOICE, self::CREDIT_NOTE], $columns->headers($this->form), 'Invoices issued once paid ask for nothing.');
        self::assertSame([
            'paid' => [
                self::INVOICE => '2027-00001',
                self::CREDIT_NOTE => '',
            ],
            'refunded' => [
                self::INVOICE => '2027-00002',
                self::CREDIT_NOTE => '2027-00003',
            ],
            'open' => [
                self::INVOICE => '',
                self::CREDIT_NOTE => '',
            ],
        ], $columns->cells($this->form, [$paid, $refunded, $open]));
    }

    public function testInvoicesThatAskForPaymentAddTheirDueDateReferenceAndWhatIsStillOpen(): void
    {
        $partly = $this->submission('partly');
        $paid = $this->submission('paid');
        $online = $this->submission('online');
        $partlyOrder = $this->askPayment($partly, '2027-00001', 'RF18 0000 1');
        $paidOrder = $this->askPayment($paid, '2027-00002', 'RF18 0000 2');
        $this->issue($online, '2027-00003');
        $day = new \DateTimeImmutable('2027-03-05');
        $partlyOrder->offlinePayments()->receive(1000, $day, $day);
        $paidOrder->offlinePayments()->receive($paidOrder->getTotal()->minor, $day, $day);

        $columns = $this->columns();

        self::assertSame([self::INVOICE, self::CREDIT_NOTE, self::DUE_DATE, self::REFERENCE, self::OPEN], $columns->headers($this->form));
        self::assertSame([
            'partly' => [
                self::INVOICE => '2027-00001',
                self::CREDIT_NOTE => '',
                self::DUE_DATE => '2027-03-15',
                self::REFERENCE => 'RF18 0000 1',
                self::OPEN => '18.00',
            ],
            'paid' => [
                self::INVOICE => '2027-00002',
                self::CREDIT_NOTE => '',
                self::DUE_DATE => '2027-03-15',
                self::REFERENCE => 'RF18 0000 2',
                self::OPEN => '0.00',
            ],
            'online' => [
                self::INVOICE => '2027-00003',
                self::CREDIT_NOTE => '',
            ],
        ], $columns->cells($this->form, [$partly, $paid, $online]));
    }

    private function askPayment(Submission $submission, string $number, string $reference): Order
    {
        $issuedAt = new \DateTimeImmutable('2027-03-01 10:00');
        $order = InvoiceFixtures::order($submission, placedAt: $issuedAt, paymentMethod: OrderPaymentMethod::Offline);
        $this->invoices->issued[] = Invoice::forOrder($order, InvoiceFixtures::completeShop(), InvoiceFixtures::layoutVersion(), $number, $issuedAt, new PaymentRequest($issuedAt->setTime(0, 0), 14, $reference));

        return $order;
    }

    private function columns(): InvoiceExportColumns
    {
        return new InvoiceExportColumns($this->invoices, new IdentityTranslator());
    }

    private function submission(string $uuid): Submission
    {
        return new Submission($this->form, $uuid);
    }

    private function issue(Submission $submission, string $number, string $issuedAt = '2027-03-01'): Invoice
    {
        $invoice = Invoice::forOrder(InvoiceFixtures::order($submission), InvoiceFixtures::completeShop(), InvoiceFixtures::layoutVersion(), $number, new \DateTimeImmutable($issuedAt));
        $this->invoices->issued[] = $invoice;

        return $invoice;
    }

    private function creditNote(Invoice $invoice, string $number): void
    {
        $this->invoices->issued[] = Invoice::creditNoteFor($invoice, InvoiceFixtures::completeShop(), InvoiceFixtures::layoutVersion(), $number, 'refund-1', new \DateTimeImmutable('2027-04-01'));
    }
}

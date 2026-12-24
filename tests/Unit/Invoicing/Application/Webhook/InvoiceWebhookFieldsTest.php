<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\Webhook;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Invoicing\Application\Webhook\InvoiceWebhookFields;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\PaymentRequest;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryInvoices;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;

final class InvoiceWebhookFieldsTest extends TestCase
{
    private InMemoryInvoices $invoices;

    private Form $form;

    #[\Override]
    protected function setUp(): void
    {
        $this->invoices = new InMemoryInvoices();
        $this->form = new Form('form');
    }

    public function testNumbersAreNullWithoutDocuments(): void
    {
        self::assertSame([
            'invoiceNumber' => null,
            'creditNoteNumber' => null,
            'dueDate' => null,
            'amountOpenMinor' => null,
        ], new InvoiceWebhookFields($this->invoices)->submissionFields($this->submission('a')));
    }

    public function testTheInvoiceAndItsCreditNoteAreBothReported(): void
    {
        $submission = $this->submission('a');
        $this->creditNote($this->issue($submission, '2027-00001'), '2027-00002');

        self::assertSame([
            'invoiceNumber' => '2027-00001',
            'creditNoteNumber' => '2027-00002',
            'dueDate' => null,
            'amountOpenMinor' => null,
        ], new InvoiceWebhookFields($this->invoices)->submissionFields($submission));
    }

    public function testAnInvoiceThatAsksForPaymentReportsItsDueDateAndWhatIsOpen(): void
    {
        $submission = $this->submission('a');
        $order = InvoiceFixtures::order($submission, placedAt: new \DateTimeImmutable('2027-03-01 10:00'), paymentMethod: OrderPaymentMethod::Offline);
        $issuedAt = new \DateTimeImmutable('2027-03-01');
        $this->invoices->issued[] = Invoice::forOrder($order, InvoiceFixtures::completeShop(), InvoiceFixtures::layoutVersion(), '2027-00001', $issuedAt, new PaymentRequest($issuedAt, 14, '2027-00001'));
        $order->offlinePayments()->receive(1000, new \DateTimeImmutable('2027-03-05'), new \DateTimeImmutable('2027-03-05 12:00'));

        $fields = new InvoiceWebhookFields($this->invoices)->submissionFields($submission);

        self::assertSame('2027-03-15', $fields['dueDate']);
        self::assertSame($order->getTotal()->minor - 1000, $fields['amountOpenMinor']);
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

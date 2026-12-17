<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\Export;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Invoicing\Application\Export\PaymentRequestExportColumns;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\PaymentRequest;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryInvoices;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;

final class PaymentRequestExportColumnsTest extends TestCase
{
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

    public function testFormsWhoseInvoicesAskForNothingGetNoColumns(): void
    {
        $submission = new Submission($this->form, 'paid-online');
        $this->invoices->issued[] = Invoice::forOrder(InvoiceFixtures::order($submission), InvoiceFixtures::completeShop(), InvoiceFixtures::layoutVersion(), '2027-00001', new \DateTimeImmutable('2027-03-01'));

        self::assertSame([], $this->columns()->headers($this->form));
        self::assertSame([], $this->columns()->cells($this->form, [$submission]));
    }

    public function testEachSubmissionGetsItsDueDateReferenceAndWhatIsStillOpen(): void
    {
        $partly = new Submission($this->form, 'partly');
        $paid = new Submission($this->form, 'paid');
        $none = new Submission($this->form, 'none');
        $partlyOrder = $this->askPayment($partly, '2027-00001', 'RF18 0000 1');
        $paidOrder = $this->askPayment($paid, '2027-00002', 'RF18 0000 2');
        $day = new \DateTimeImmutable('2027-03-05');
        $partlyOrder->receivePayment(1000, $day, $day);
        $paidOrder->receivePayment($paidOrder->getTotal()->minor, $day, $day);

        $columns = $this->columns();

        self::assertSame([self::DUE_DATE, self::REFERENCE, self::OPEN], $columns->headers($this->form));
        self::assertSame([
            'partly' => [
                self::DUE_DATE => '2027-03-15',
                self::REFERENCE => 'RF18 0000 1',
                self::OPEN => '18,00',
            ],
            'paid' => [
                self::DUE_DATE => '2027-03-15',
                self::REFERENCE => 'RF18 0000 2',
                self::OPEN => '0,00',
            ],
            'none' => [
                self::DUE_DATE => '',
                self::REFERENCE => '',
                self::OPEN => '',
            ],
        ], $columns->cells($this->form, [$partly, $paid, $none]));
    }

    private function columns(): PaymentRequestExportColumns
    {
        return new PaymentRequestExportColumns($this->invoices, new IdentityTranslator());
    }

    private function askPayment(Submission $submission, string $number, string $reference): Order
    {
        $issuedAt = new \DateTimeImmutable('2027-03-01 10:00');
        $order = InvoiceFixtures::order($submission, placedAt: $issuedAt, paymentMethod: OrderPaymentMethod::Offline);
        $this->invoices->issued[] = Invoice::forOrder($order, InvoiceFixtures::completeShop(), InvoiceFixtures::layoutVersion(), $number, $issuedAt, new PaymentRequest($issuedAt->setTime(0, 0), 14, $reference));

        return $order;
    }
}

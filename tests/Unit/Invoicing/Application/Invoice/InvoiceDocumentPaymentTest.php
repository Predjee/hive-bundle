<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\Invoice;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceDocument;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBodyMode;
use Yiggle\Hive\Invoicing\Domain\Model\PaymentRequest;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Shop\BankAccount;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;

final class InvoiceDocumentPaymentTest extends TestCase
{
    private const string REFERENCE = 'RF18 5390 0754 7034';

    public function testAnInvoiceIssuedBeforePaymentSaysWhatToPayByWhenAndWhere(): void
    {
        $payment = $this->document()->payment($this->invoice(new PaymentRequest(new \DateTimeImmutable('2027-01-31'), 30, self::REFERENCE)), 'en');

        self::assertNotNull($payment);
        self::assertSame('March 2, 2027', $payment->dueDate);
        self::assertSame(self::REFERENCE, $payment->reference);
        self::assertStringContainsString('28.00', $payment->amountDue);
        self::assertSame('yiggle_hive.commerce.invoice.iban: NL91 ABNA 0417 1643 00', $payment->bankAccount);
        self::assertSame('Yiggle B.V.', $payment->accountHolder);
        self::assertSame('yiggle_hive.commerce.invoice.payment_terms', $payment->terms);
        self::assertStringStartsWith("BCD\n002\n1\nSCT\n", (string) $payment->transferCode);
    }

    public function testADomesticAccountNamesItsNumberBankCodeBankAndBic(): void
    {
        $shop = InvoiceFixtures::completeShop();
        $shop->changePayment($shop->payment()->withBankAccount(BankAccount::domestic('123456789', '021000021', 'First Bank', 'FBNKUS33')));
        $invoice = Invoice::forOrder($this->order(), $shop, InvoiceFixtures::layoutVersion(), '2027-00001', new \DateTimeImmutable('2027-03-01'), new PaymentRequest(new \DateTimeImmutable('2027-03-01'), 14, self::REFERENCE));

        $payment = $this->document()->payment($invoice, 'en');

        self::assertNotNull($payment);
        self::assertSame(
            'yiggle_hive.commerce.invoice.account_number: 123456789 · yiggle_hive.commerce.invoice.bank_code: 021000021 · First Bank · yiggle_hive.commerce.invoice.bic: FBNKUS33',
            $payment->bankAccount,
        );
        self::assertNull($payment->transferCode, 'An EPC QR code only pays into an IBAN.');
    }

    public function testAnInvoiceIssuedOnPaymentAndItsCreditNoteAskForNothing(): void
    {
        $invoice = $this->invoice(null);
        $creditNote = Invoice::creditNoteFor($this->invoice(new PaymentRequest(new \DateTimeImmutable('2027-03-01'), 14, self::REFERENCE)), InvoiceFixtures::completeShop(), InvoiceFixtures::layoutVersion(), '2027-00002', 'cancel', new \DateTimeImmutable('2027-03-02'));

        self::assertNull($this->document()->payment($invoice, 'en'));
        self::assertNull($this->document()->payment($creditNote, 'en'));
        self::assertNull($this->document()->view($invoice, 'en', InvoiceBodyMode::EveryLine)->payment);
    }

    private function invoice(?PaymentRequest $request): Invoice
    {
        return Invoice::forOrder($this->order(), InvoiceFixtures::completeShop(), InvoiceFixtures::layoutVersion(), '2027-00001', new \DateTimeImmutable('2027-03-01'), $request);
    }

    private function order(): Order
    {
        return InvoiceFixtures::order(new Submission(new Form('form'), 'a'), paymentMethod: OrderPaymentMethod::Offline);
    }

    private function document(): InvoiceDocument
    {
        return new InvoiceDocument(new MoneyFormatter(), new IdentityTranslator(), 'en');
    }
}

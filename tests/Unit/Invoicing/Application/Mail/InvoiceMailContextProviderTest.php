<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\Mail;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Symfony\Component\Translation\LocaleSwitcher;
use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Receipt\Receipt;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceDocument;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceLinkGeneratorInterface;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoicePaymentView;
use Yiggle\Hive\Invoicing\Application\Mail\InvoiceMailContextProvider;
use Yiggle\Hive\Invoicing\Application\Mail\InvoicePaymentInstructions;
use Yiggle\Hive\Invoicing\Domain\Mail\InvoiceMailType;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Invoicing\Domain\Model\PaymentRequest;
use Yiggle\Hive\Invoicing\Domain\Model\ReminderSchedule;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryFormInvoiceSettings;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryInvoices;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;
use Yiggle\Hive\Tests\Support\Ordering\InMemoryOrders;

final class InvoiceMailContextProviderTest extends TestCase
{
    private const string REFERENCE = 'RF18 5390 0754 7034';

    private Form $form;

    private Submission $submission;

    private Order $order;

    private InMemoryOrders $orders;

    private InMemoryInvoices $invoices;

    #[\Override]
    protected function setUp(): void
    {
        $this->form = new Form('form');
        $this->submission = new Submission($this->form, 'a');
        $this->order = InvoiceFixtures::order($this->submission, paymentMethod: OrderPaymentMethod::Offline);
        $this->orders = new InMemoryOrders();
        $this->orders->add($this->order);
        $this->invoices = new InMemoryInvoices();
    }

    public function testTheConfirmationOfAnOpenOrderCarriesItsPaymentInstructions(): void
    {
        $this->issue(new PaymentRequest(new \DateTimeImmutable('2027-03-01'), 14, self::REFERENCE));

        $instructions = $this->provider(InvoiceMode::OnPlacement)->context($this->form, $this->submission, null)['paymentInstructions'];
        $variables = $this->provider(InvoiceMode::OnPlacement)->variables($this->form, $this->submission, new Receipt([], 0));

        self::assertInstanceOf(InvoicePaymentView::class, $instructions);
        self::assertSame(self::REFERENCE, $instructions->reference);
        self::assertSame(self::REFERENCE, $variables['payment_reference']);
        self::assertSame(self::REFERENCE, $variables['betalingskenmerk']);
        self::assertSame('2027-00001', $variables['invoice_number']);
        self::assertSame('2027-00001', $variables['factuurnummer']);
        self::assertSame('March 15, 2027', $variables['due_date']);
        self::assertSame($variables['amount_due'], $variables['te_betalen']);
        self::assertStringContainsString('NL91 ABNA 0417 1643 00', $variables['bank_account']);
    }

    public function testAPaidOrderAndAnInvoiceIssuedOnPaymentHaveNoInstructions(): void
    {
        $this->issue(null);

        self::assertNull($this->provider(InvoiceMode::OnPayment)->context($this->form, $this->submission, null)['paymentInstructions']);
        self::assertSame('', $this->provider(InvoiceMode::OnPayment)->variables($this->form, $this->submission, new Receipt([], 0))['payment_reference']);

        $this->invoices->issued = [];
        $this->issue(new PaymentRequest(new \DateTimeImmutable('2027-03-01'), 14, self::REFERENCE));
        $this->order->offlinePayments()->receive($this->order->getTotal()->minor, new \DateTimeImmutable('2027-03-02'), new \DateTimeImmutable('2027-03-02'));

        self::assertNull($this->provider(InvoiceMode::OnPlacement)->context($this->form, $this->submission, null)['paymentInstructions']);
    }

    public function testAReminderSaysWhatIsStillOpenAndWhichReminderItIs(): void
    {
        $this->issue(new PaymentRequest(new \DateTimeImmutable('2027-03-01'), 14, self::REFERENCE));
        $this->order->offlinePayments()->receive(1000, new \DateTimeImmutable('2027-03-02'), new \DateTimeImmutable('2027-03-02'));
        $provider = $this->provider(InvoiceMode::OnPlacement);

        self::assertSame('', $provider->variables($this->form, $this->submission, new Receipt([], 0))['reminder_number']);

        Invoice::of($this->invoices->issued[0])->remind(new \DateTimeImmutable('2027-03-20'), new ReminderSchedule([3]));
        $variables = $provider->variables($this->form, $this->submission, new Receipt([], 0));

        self::assertSame(new MoneyFormatter()->format($this->order->getTotal()->minor - 1000, $this->order->getCurrency(), 'en'), $variables['amount_open']);
        self::assertSame($variables['amount_open'], $variables['openstaand_bedrag']);
        self::assertSame('1', $variables['reminder_number']);
        self::assertSame('1', $variables['herinnering']);
    }

    public function testAReminderCarriesTheInvoiceAndWhatIsStillOpen(): void
    {
        $this->issue(new PaymentRequest(new \DateTimeImmutable('2027-03-01'), 14, self::REFERENCE));
        $this->order->offlinePayments()->receive(1000, new \DateTimeImmutable('2027-03-02'), new \DateTimeImmutable('2027-03-02'));

        $context = $this->provider(InvoiceMode::OnPlacement)->context($this->form, $this->submission, new StatusMailOccasion(InvoiceMailType::InvoiceReminder, '1'));

        self::assertSame('https://example.test/invoice', $context['invoiceUrl']);
        $instructions = $context['paymentInstructions'];
        self::assertInstanceOf(InvoicePaymentView::class, $instructions);
        self::assertSame(new MoneyFormatter()->format($this->order->getTotal()->minor - 1000, $this->order->getCurrency(), 'en'), $instructions->amountDue);
        self::assertSame(self::REFERENCE, $instructions->reference);
        self::assertSame('March 15, 2027', $instructions->dueDate);
        self::assertNull($instructions->transferCode, 'Its QR code would ask for the whole amount.');
        self::assertTrue($context['paymentOverdue']);
        self::assertFalse($this->provider(InvoiceMode::OnPlacement)->context($this->form, $this->submission, null)['paymentOverdue'], 'The confirmation keeps its terms.');
    }

    public function testThePickerOffersThePaymentVariablesOnlyOnFormsThatInvoiceOnPlacement(): void
    {
        self::assertSame(['invoice_number', 'amount_due', 'amount_open', 'due_date', 'payment_reference', 'bank_account', 'reminder_number'], $this->provider(InvoiceMode::OnPlacement)->variableNames($this->form));
        self::assertSame([], $this->provider(InvoiceMode::OnPayment)->variableNames($this->form));
    }

    private function issue(?PaymentRequest $request): void
    {
        $this->invoices->issued[] = Invoice::forOrder($this->order, InvoiceFixtures::completeShop(), InvoiceFixtures::layoutVersion(), '2027-00001', new \DateTimeImmutable('2027-03-01'), $request);
    }

    private function provider(InvoiceMode $mode): InvoiceMailContextProvider
    {
        return new InvoiceMailContextProvider(
            $this->orders,
            $this->invoices,
            new class() implements InvoiceLinkGeneratorInterface {
                #[\Override]
                public function generate(InvoiceInterface $invoice): string
                {
                    return 'https://example.test/invoice';
                }
            },
            InMemoryFormInvoiceSettings::with($this->form, $mode),
            new InvoicePaymentInstructions(new InvoiceDocument(new MoneyFormatter(), new IdentityTranslator(), 'en'), new FormLocale(new LocaleSwitcher('en', []), 'en'), new MoneyFormatter()),
        );
    }
}

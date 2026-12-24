<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Invoicing;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Webhook\WebhookEvent;
use Yiggle\Hive\Invoicing\Application\Admin\InvoicingAdminKeys;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceRenderer;
use Yiggle\Hive\Invoicing\Application\Invoice\MissedInvoices;
use Yiggle\Hive\Invoicing\Domain\Model\FormInvoiceSettings;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Invoicing\Infrastructure\Twig\HtmlInvoiceRenderer;
use Yiggle\Hive\Notification\Application\Webhook\Payload\WebhookPayloadBuilder;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Payment\Domain\Model\FormPaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandOverrides;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyle;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;
use Yiggle\Hive\Tests\Support\Kernel\Payment\TestPaymentProvider;
use Yiggle\Hive\Tests\Support\Kernel\Security\TestSecurityChecker;

final class InvoiceIssuingFunctionalTest extends FunctionalTestCase
{
    public function testAPaidSubmissionGetsOneInvoiceAndARefundACreditNote(): void
    {
        $this->createOpenPayment(InvoiceMode::OnPayment);
        $provider = $this->provider();

        $provider->status = PaymentStatus::Completed;
        $this->webhook();
        $this->webhook();

        $invoices = $this->invoices();
        self::assertCount(1, $invoices);
        self::assertSame(InvoiceType::Invoice, $invoices[0]->getType());
        self::assertMatchesRegularExpression('/^\d{4}-00001$/', $invoices[0]->getNumber());
        self::assertSame(2800, $invoices[0]->getTotalMinor());

        $provider->status = PaymentStatus::Refunded;
        $this->webhook();
        $this->webhook();

        $invoices = $this->invoices();
        self::assertCount(2, $invoices);
        self::assertSame(InvoiceType::CreditNote, $invoices[1]->getType());
        self::assertMatchesRegularExpression('/^\d{4}-00002$/', $invoices[1]->getNumber());
        self::assertSame(-2800, $invoices[1]->getTotalMinor());
        self::assertSame($invoices[0]->getNumber(), $invoices[1]->getCreditedInvoiceNumber());

        $submission = $this->em->find(Submission::class, 'invoice-submission');
        self::assertNotNull($submission);
        $payloads = self::getContainer()->get(WebhookPayloadBuilder::class);
        self::assertInstanceOf(WebhookPayloadBuilder::class, $payloads);
        $payload = $payloads->build($submission, WebhookEvent::Completed, 'delivery');
        self::assertSame($invoices[0]->getNumber(), $payload['submission']['invoiceNumber'] ?? null);
        self::assertSame($invoices[1]->getNumber(), $payload['submission']['creditNoteNumber'] ?? null);
    }

    public function testAnInvoiceKeepsTheLayoutItWasIssuedWith(): void
    {
        $this->createOpenPayment(InvoiceMode::OnPayment);
        $this->houseStyle('#1D4ED8');
        $provider = $this->provider();
        $provider->status = PaymentStatus::Completed;
        $this->webhook();

        $this->houseStyle('#B45309');
        $provider->status = PaymentStatus::Refunded;
        $this->webhook();

        [$invoice, $creditNote] = $this->invoices();
        self::assertSame(1, $invoice->getLayoutVersion()->getNumber());
        self::assertSame(2, $creditNote->getLayoutVersion()->getNumber(), 'A changed house style reaches the next document without saving the layout.');
        self::assertSame('#b45309', $creditNote->getLayoutVersion()->brand()->accent);
        $htmlRenderer = self::getContainer()->get(HtmlInvoiceRenderer::class);
        self::assertInstanceOf(HtmlInvoiceRenderer::class, $htmlRenderer);
        $renderer = new InvoiceRenderer($htmlRenderer);
        $html = $renderer->render($invoice, 'nl')->content;
        self::assertStringContainsString('#1d4ed8', $html, 'An issued invoice keeps the brand of its version.');
        self::assertStringNotContainsString('#b45309', $html);

        $this->client->request('GET', '/admin/api/hive/invoices/' . $invoice->getId());
        self::assertResponseIsSuccessful();
    }

    public function testTheInvoiceListShowsInvoicesAndCreditNotesNewestFirstAndFiltersThem(): void
    {
        $this->createOpenPayment(InvoiceMode::OnPayment);
        $provider = $this->provider();
        $provider->status = PaymentStatus::Completed;
        $this->webhook();
        $provider->status = PaymentStatus::Refunded;
        $this->webhook();
        [$invoice, $creditNote] = $this->invoices();

        $rows = $this->invoiceList([]);
        self::assertSame([$creditNote->getNumber(), $invoice->getNumber()], array_column($rows, 'number'));
        self::assertSame('Credited', $rows[1]['status']);
        self::assertSame('credited', $rows[1]['statusKey']);
        self::assertNull($rows[0]['status'], 'A credit note has no status of its own.');
        self::assertSame('credit_note', $rows[0]['kindKey']);

        self::assertSame([$creditNote->getNumber()], array_column($this->invoiceList([
            'chip' => 'credit_notes',
        ]), 'number'));
        self::assertSame([$invoice->getNumber()], array_column($this->invoiceList([
            'chip' => 'credited',
        ]), 'number'));
        self::assertSame([], $this->invoiceList([
            'chip' => 'open',
        ]));
        self::assertSame([$invoice->getNumber()], array_column($this->invoiceList([
            'search' => $invoice->getNumber(),
        ]), 'number'));
        self::assertSame([], $this->invoiceList([
            'filter' => [
                'issuedAt' => [
                    'to' => '2000-01-01',
                ],
            ],
        ]));
    }

    public function testTheInvoiceListCountsEveryViewWithinTheSearchAndNamesTheFormsToFilterOn(): void
    {
        $this->createOpenPayment(InvoiceMode::OnPayment);
        $provider = $this->provider();
        $provider->status = PaymentStatus::Completed;
        $this->webhook();
        $provider->status = PaymentStatus::Refunded;
        $this->webhook();
        [$invoice] = $this->invoices();

        $data = $this->invoiceListData([]);
        self::assertSame(
            [
                'all' => 2,
                'open' => 0,
                'overdue' => 0,
                'paid' => 0,
                'credited' => 1,
                'credit_notes' => 1,
            ],
            array_column($data['counts'], 'count', 'key'),
        );
        self::assertSame('Credit notes', array_column($data['counts'], 'label', 'key')['credit_notes']);
        self::assertCount(1, $data['forms']);

        $counts = array_column($this->invoiceListData([
            'search' => $invoice->getNumber(),
        ])['counts'], 'count', 'key');
        self::assertSame(1, $counts['all']);
        self::assertSame(0, $counts['credit_notes']);

        self::assertSame([], $this->invoiceList([
            'filter' => [
                'form' => ['another-form'],
            ],
        ]));
    }

    public function testTheInvoiceViewShowsTheDocumentAsIssuedAndWhereTheSubmissionIs(): void
    {
        $this->createOpenPayment(InvoiceMode::OnPayment);
        $this->provider()->status = PaymentStatus::Completed;
        $this->webhook();
        [$invoice] = $this->invoices();

        $this->client->request('GET', '/admin/api/hive/invoices/' . $invoice->getId() . '/summary');
        self::assertResponseIsSuccessful();
        $summary = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($summary);
        self::assertSame($invoice->getNumber(), $summary['number']);
        self::assertSame('invoice-submission', $summary['submissionId']);

        $this->client->request('GET', '/admin/api/hive/invoices/' . $invoice->getId() . '/document');
        self::assertResponseIsSuccessful();
        self::assertStringStartsWith('inline', (string) $this->client->getResponse()->headers->get('Content-Disposition'));
        self::assertStringContainsString("frame-ancestors 'self'", (string) $this->client->getResponse()->headers->get('Content-Security-Policy'), 'The invoice view shows it in a frame.');
    }

    public function testTheInvoiceListNeedsItsPermission(): void
    {
        $this->client->disableReboot();
        $checker = self::getContainer()->get(TestSecurityChecker::class);
        self::assertInstanceOf(TestSecurityChecker::class, $checker);
        $checker->deny(InvoicingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);

        $this->client->request('GET', '/admin/api/hive/invoices');
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
        $this->client->request('GET', '/admin/api/hive/invoices/any/summary');
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testEveryInvoiceDocumentNeedsTheInvoicesPermissionAsWell(): void
    {
        $this->createOpenPayment(InvoiceMode::OnPayment);
        $this->provider()->status = PaymentStatus::Completed;
        $this->webhook();
        $invoice = $this->invoices()[0];
        $checker = self::getContainer()->get(TestSecurityChecker::class);
        self::assertInstanceOf(TestSecurityChecker::class, $checker);
        $checker->deny(InvoicingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);

        foreach (['', '/document', '/e-invoice', '/summary'] as $route) {
            $this->client->request('GET', '/admin/api/hive/invoices/' . $invoice->getId() . $route);
            self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN, 'invoices/{id}' . $route);
        }
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return list<array<string, mixed>>
     */
    private function invoiceList(array $query): array
    {
        return $this->invoiceListData($query)['_embedded']['hive_invoices'];
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return array<string, mixed>
     */
    private function invoiceListData(array $query): array
    {
        $this->client->request('GET', '/admin/api/hive/invoices?' . http_build_query($query));
        self::assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    public function testAnOrderPaidWhileABusinessDetailWasMissingGetsItsInvoiceOnceTheDetailIsFilledIn(): void
    {
        $shop = InvoiceFixtures::completeShop();
        $shop->changePayment($shop->payment()->withBankAccount(null));
        $this->createOpenPayment(InvoiceMode::OnPayment, $shop);
        $this->provider()->status = PaymentStatus::Completed;
        $this->webhook();

        self::assertSame([], $this->invoices());
        self::assertSame(1, $this->missedInvoices()->count());

        $this->client->request('PUT', '/admin/api/hive/shop-settings/shop', server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: json_encode([
            'bankAccount' => 'NL91 ABNA 0417 1643 00',
        ], \JSON_THROW_ON_ERROR));
        self::assertResponseIsSuccessful();

        $invoices = $this->invoices();
        self::assertCount(1, $invoices);
        self::assertSame(InvoiceType::Invoice, $invoices[0]->getType());
        self::assertSame(0, $this->missedInvoices()->count());
        self::assertSame(0, $this->missedInvoices()->issue(), 'Issuing again gives no second invoice.');
    }

    public function testAFormThatSendsNoInvoiceGetsNone(): void
    {
        $this->createOpenPayment(InvoiceMode::Off);
        $this->provider()->status = PaymentStatus::Completed;

        $this->webhook();

        self::assertSame([], $this->invoices());
    }

    private function createOpenPayment(InvoiceMode $mode, ?ShopSettings $shop = null): void
    {
        $this->client->disableReboot();
        $form = new Form('invoice-wizard');
        $form->rename('Invoice wizard');
        $submission = new Submission($form, 'invoice-submission');
        $submission->awaitPayment();
        $payment = new SubmissionPayment($submission, 2800, 'EUR', 'test')->recordCheckout('tr_invoice');
        $this->em->persist($form);
        $this->em->persist($submission);
        $this->em->persist($payment);
        $this->em->persist(new FormPaymentSettings($form, new PaymentSettings(PaymentMode::Online, 'test')));
        $this->em->persist(new FormInvoiceSettings($form, $mode));
        $this->em->persist(InvoiceFixtures::order($submission));
        $this->em->persist($shop ?? InvoiceFixtures::completeShop());
        $this->em->flush();
    }

    private function houseStyle(string $linkColor): void
    {
        $houseStyle = $this->em->find(HouseStyle::class, HouseStyle::ID);
        if (! $houseStyle instanceof HouseStyle) {
            $houseStyle = new HouseStyle();
            $this->em->persist($houseStyle);
        }
        $houseStyle->restyle(new BrandOverrides(colors: [
            'primary_text' => BrandColor::fromHex($linkColor),
        ]));
        $this->em->flush();
    }

    private function missedInvoices(): MissedInvoices
    {
        $missedInvoices = self::getContainer()->get(MissedInvoices::class);
        self::assertInstanceOf(MissedInvoices::class, $missedInvoices);

        return $missedInvoices;
    }

    private function provider(): TestPaymentProvider
    {
        $provider = self::getContainer()->get(TestPaymentProvider::class);
        self::assertInstanceOf(TestPaymentProvider::class, $provider);

        return $provider;
    }

    private function webhook(): void
    {
        $this->client->request('POST', '/_hive/webhook/test', [
            'id' => 'tr_invoice',
        ]);
        self::assertResponseIsSuccessful();
    }

    /**
     * @return list<Invoice>
     */
    private function invoices(): array
    {
        $this->em->clear();

        /** @var list<Invoice> $invoices */
        $invoices = $this->em->getRepository(Invoice::class)->findBy([], [
            'number' => 'ASC',
        ]);

        return $invoices;
    }
}

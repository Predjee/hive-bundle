<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Invoicing;

use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\EInvoiceDeliverySignalProvider;
use Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\Message\SendEInvoice;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceIssuer;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryFailed;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryStatus;
use Yiggle\Hive\Invoicing\Domain\Model\EInvoiceDelivery;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Ordering\Domain\Model\BillingDetails;
use Yiggle\Hive\Shared\Domain\Tax\TaxScheme;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tax\Domain\Model\CustomerTaxProfile;
use Yiggle\Hive\Tax\Domain\Model\TaxIdCheck;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Invoicing\FakePeppolAccessPoint;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;

final class EInvoiceDeliveryFunctionalTest extends FunctionalTestCase
{
    private const string BUYER = '0208:0455566636';

    public function testABuyerOnPeppolGetsTheEInvoiceThereAndTheStatusShowsInSales(): void
    {
        $this->accessPoint()->registered = [self::BUYER];
        $invoice = $this->send($this->issue());

        $delivery = $this->delivery($invoice);
        self::assertSame(EInvoiceDeliveryStatus::Sent, $delivery->status());
        self::assertSame(self::BUYER, $delivery->recipient());
        self::assertStringContainsString('<cbc:EndpointID schemeID="0208">0455566636</cbc:EndpointID>', (string) $this->accessPoint()->sent);
        self::assertSame('sent', $this->summary($invoice)['eInvoiceDelivery']['status'] ?? null);
    }

    public function testABuyerNotOnPeppolIsNotReachedAndSendingTwiceSendsOnce(): void
    {
        $invoice = $this->send($this->send($this->issue()));

        self::assertSame(EInvoiceDeliveryStatus::NotReached, $this->delivery($invoice)->status());
        self::assertSame(['0208:0455566636', '9925:BE0455566636'], $this->accessPoint()->asked);
    }

    public function testAFailedLookupLeavesTheCreditNoteIssuedAndTheDeliveryWaitingForTheNextTry(): void
    {
        $invoice = $this->issue();
        $this->accessPoint()->lookupFailure = EInvoiceDeliveryFailed::temporarily('SMP not reachable');

        $creditNote = $this->issuer()->creditNote($invoice->getOrder() ?? self::fail('No order.'), 'refund:all');

        self::assertNotNull($creditNote);
        $delivery = $this->delivery($creditNote);
        self::assertSame(EInvoiceDeliveryStatus::Queued, $delivery->status());
        self::assertSame(2, $delivery->attempts());
        self::assertSame('SMP not reachable', $delivery->lastError());
    }

    public function testADeliveryTheAccessPointRefusesFailsOnceAndShowsOnTheProcessingDashboard(): void
    {
        $this->accessPoint()->registered = [self::BUYER];
        $this->accessPoint()->sendFailure = EInvoiceDeliveryFailed::permanently('[BR-CO-15] totals do not add up');
        $invoice = $this->send($this->issue());

        $delivery = $this->delivery($invoice);
        self::assertSame(EInvoiceDeliveryStatus::Failed, $delivery->status());
        self::assertSame(1, $this->failedSignal());
        $summary = $this->summary($invoice)['eInvoiceDelivery'] ?? [];
        self::assertSame(['failed', '[BR-CO-15] totals do not add up'], [$summary['status'] ?? null, $summary['error'] ?? null]);
    }

    public function testOnlyASignedWebhookMovesADeliveryOn(): void
    {
        $this->accessPoint()->registered = [self::BUYER];
        $invoice = $this->send($this->issue());
        $messageId = (string) $this->delivery($invoice)->messageId();
        $body = (string) json_encode([
            'id' => $messageId,
            'status' => 'delivered',
        ]);

        $this->client->request('POST', '/_hive/e-invoice/webhook', server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: $body);
        self::assertResponseStatusCodeSame(403);
        $this->client->request('POST', '/_hive/e-invoice/webhook', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_TEST_SIGNATURE' => 'valid',
        ], content: $body);
        self::assertResponseStatusCodeSame(204);

        self::assertSame(EInvoiceDeliveryStatus::Delivered, $this->delivery($invoice)->status());
    }

    private function issue(): Invoice
    {
        $this->client->disableReboot();
        $form = new Form('e-invoice-form');
        $submission = new Submission($form, 'e-invoice-submission');
        $customer = new CustomerTaxProfile('BE', true, 'Klant NV', 'BE0455566636', TaxIdCheck::Verified);
        $order = InvoiceFixtures::order($submission, $customer, TaxScheme::ReverseCharge, new BillingDetails(null, 'Meir 10', '2000', 'Antwerpen', 'PO-4711'));
        $shop = InvoiceFixtures::completeShop();
        $shop->changeBusiness($shop->business()->withChamberOfCommerceNumber('40123456'));
        $layoutVersion = InvoiceFixtures::layoutVersion();
        $invoice = Invoice::forOrder($order, $shop, $layoutVersion, '2027-00001', new \DateTimeImmutable('2027-03-01'));
        foreach ([$form, $submission, $order, $shop, $layoutVersion->getLayout(), $invoice] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();

        return $invoice;
    }

    private function send(Invoice $invoice): Invoice
    {
        $bus = self::getContainer()->get(MessageBusInterface::class);
        self::assertInstanceOf(MessageBusInterface::class, $bus);
        $bus->dispatch(new SendEInvoice($invoice->getId()));

        return $invoice;
    }

    private function delivery(InvoiceInterface $invoice): EInvoiceDelivery
    {
        $this->em->clear();
        $delivery = $this->em->getRepository(EInvoiceDelivery::class)->findOneBy([
            'invoiceId' => $invoice->getId(),
        ]);
        self::assertInstanceOf(EInvoiceDelivery::class, $delivery);

        return $delivery;
    }

    /**
     * @return array{eInvoiceDelivery?: array{status?: string, error?: ?string}}
     */
    private function summary(Invoice $invoice): array
    {
        $this->client->request('GET', '/admin/api/hive/invoices/' . $invoice->getId() . '/summary');
        self::assertResponseIsSuccessful();
        /** @var array{eInvoiceDelivery?: array{status?: string, error?: ?string}} $summary */
        $summary = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        return $summary;
    }

    private function failedSignal(): ?int
    {
        $provider = self::getContainer()->get(EInvoiceDeliverySignalProvider::class);
        self::assertInstanceOf(EInvoiceDeliverySignalProvider::class, $provider);

        return $provider->signals(new \DateTimeImmutable())[0]->count;
    }

    private function accessPoint(): FakePeppolAccessPoint
    {
        $accessPoint = self::getContainer()->get(FakePeppolAccessPoint::class);
        self::assertInstanceOf(FakePeppolAccessPoint::class, $accessPoint);

        return $accessPoint;
    }

    private function issuer(): InvoiceIssuer
    {
        $issuer = self::getContainer()->get(InvoiceIssuer::class);
        self::assertInstanceOf(InvoiceIssuer::class, $issuer);

        return $issuer;
    }
}

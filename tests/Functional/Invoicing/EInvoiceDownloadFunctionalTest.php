<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Invoicing;

use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Invoicing\Application\EInvoice\Ubl\PeppolBisUblWriter;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Ordering\Domain\Model\BillingDetails;
use Yiggle\Hive\Shared\Domain\Tax\TaxScheme;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tax\Domain\Model\CustomerTaxProfile;
use Yiggle\Hive\Tax\Domain\Model\TaxIdCheck;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;

final class EInvoiceDownloadFunctionalTest extends FunctionalTestCase
{
    public function testABusinessInvoiceDownloadsAsPeppolUbl(): void
    {
        $customer = new CustomerTaxProfile('BE', true, 'Klant NV', 'BE0455566636', TaxIdCheck::Verified);
        $invoice = $this->issue($customer, TaxScheme::ReverseCharge, new BillingDetails(null, 'Meir 10', '2000', 'Antwerpen', 'PO-4711'));

        self::assertSame([], $this->summary($invoice)['eInvoiceGaps']);
        $this->client->request('GET', '/admin/api/hive/invoices/' . $invoice->getId() . '/e-invoice');
        self::assertResponseIsSuccessful();
        $response = $this->client->getResponse();
        self::assertStringStartsWith(PeppolBisUblWriter::MIME_TYPE, (string) $response->headers->get('Content-Type'));
        self::assertStringContainsString('.xml', (string) $response->headers->get('Content-Disposition'));
        self::assertStringContainsString(PeppolBisUblWriter::CUSTOMIZATION_ID, (string) $response->getContent());
    }

    public function testAConsumerInvoiceHasNoEInvoiceAndTheSummarySaysWhy(): void
    {
        $invoice = $this->issue(new CustomerTaxProfile('NL'));

        self::assertContains('buyer_is_consumer', $this->summary($invoice)['eInvoiceGaps']);
        $this->expectLoggedErrors('/NotFoundHttpException/');
        $this->client->request('GET', '/admin/api/hive/invoices/' . $invoice->getId() . '/e-invoice');
        self::assertResponseStatusCodeSame(404);
    }

    private function issue(CustomerTaxProfile $customer, TaxScheme $scheme = TaxScheme::Origin, BillingDetails $billing = new BillingDetails()): Invoice
    {
        $this->client->disableReboot();
        $form = new Form('e-invoice-form');
        $submission = new Submission($form, 'e-invoice-submission');
        $order = InvoiceFixtures::order($submission, $customer, $scheme, $billing);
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

    /**
     * @return array{eInvoiceGaps: list<string>}
     */
    private function summary(Invoice $invoice): array
    {
        $this->client->request('GET', '/admin/api/hive/invoices/' . $invoice->getId() . '/summary');
        self::assertResponseIsSuccessful();
        /** @var array{eInvoiceGaps: list<string>} $summary */
        $summary = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        return $summary;
    }
}

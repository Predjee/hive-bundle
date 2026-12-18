<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\EInvoice\Ubl;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Yiggle\Hive\Invoicing\Application\EInvoice\EInvoiceDocumentFactory;
use Yiggle\Hive\Invoicing\Application\EInvoice\Ubl\PeppolBisUblWriter;
use Yiggle\Hive\Invoicing\Application\EInvoice\Ubl\UblLinesWriter;
use Yiggle\Hive\Invoicing\Application\EInvoice\Ubl\UblPartyWriter;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceRendererInterface;
use Yiggle\Hive\Invoicing\Application\Invoice\RenderedInvoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Tests\Support\Invoicing\EInvoiceScenarios;

/**
 * Every scenario is written and checked against the UBL 2.1 schema. With `HIVE_EINVOICE_SCENARIO_DIR` set, the
 * documents are also saved there, for the Peppol schematron check in CI.
 */
final class PeppolBisUblWriterTest extends TestCase
{
    private const string SCHEMA_DIR = __DIR__ . '/../../../../../Fixtures/Ubl21/maindoc/';

    /**
     * @return iterable<string, array{InvoiceInterface}>
     */
    public static function scenarios(): iterable
    {
        foreach (EInvoiceScenarios::all() as $name => $invoice) {
            yield $name => [$invoice];
        }
    }

    #[DataProvider('scenarios')]
    public function testEveryScenarioIsCompleteAndMatchesTheUblSchema(InvoiceInterface $invoice): void
    {
        $document = $this->factory()->create($invoice, 'en');
        $xml = $this->writer()->write($document);

        self::assertSame([], $document->gaps());
        $dom = new \DOMDocument();
        $dom->loadXML($xml);
        $schema = $invoice->getType() === InvoiceType::CreditNote ? 'UBL-CreditNote-2.1.xsd' : 'UBL-Invoice-2.1.xsd';
        $previous = libxml_use_internal_errors(true);
        $valid = $dom->schemaValidate(self::SCHEMA_DIR . $schema);
        $errors = array_map(static fn (\LibXMLError $error): string => trim($error->message), libxml_get_errors());
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        self::assertTrue($valid, implode("\n", $errors));
        $this->save($invoice, $xml);
    }

    public function testAnInvoiceNamesThePeppolProfileTheBuyerAndThePdfCopy(): void
    {
        $xpath = $this->xpath(EInvoiceScenarios::all()['nl-nl pay on invoice']);

        self::assertSame(PeppolBisUblWriter::CUSTOMIZATION_ID, $xpath->evaluate('string(/inv:Invoice/cbc:CustomizationID)'));
        self::assertSame('380', $xpath->evaluate('string(/inv:Invoice/cbc:InvoiceTypeCode)'));
        self::assertSame('PO-4711', $xpath->evaluate('string(/inv:Invoice/cbc:BuyerReference)'));
        self::assertSame('2027-03-15', $xpath->evaluate('string(/inv:Invoice/cbc:DueDate)'));
        self::assertSame('0106', $xpath->evaluate('string(//cac:AccountingCustomerParty//cbc:EndpointID/@schemeID)'));
        self::assertSame('30123456', $xpath->evaluate('string(//cac:AccountingCustomerParty//cbc:EndpointID)'));
        self::assertSame('NL987654321B01', $xpath->evaluate('string(//cac:AccountingCustomerParty//cac:PartyTaxScheme/cbc:CompanyID)'));
        self::assertSame('application/pdf', $xpath->evaluate('string(//cbc:EmbeddedDocumentBinaryObject/@mimeCode)'));
        self::assertSame('%PDF-copy', base64_decode((string) $xpath->evaluate('string(//cbc:EmbeddedDocumentBinaryObject)'), true));
        self::assertSame('58', $xpath->evaluate('string(//cac:PaymentMeans/cbc:PaymentMeansCode)'));
        self::assertSame('NL91ABNA0417164300', $xpath->evaluate('string(//cac:PayeeFinancialAccount/cbc:ID)'));
        self::assertSame('28.00', $xpath->evaluate('string(//cac:LegalMonetaryTotal/cbc:PayableAmount)'));
    }

    public function testADiscountHasANegativeQuantityAndAPositiveNetPrice(): void
    {
        $xpath = $this->xpath(EInvoiceScenarios::all()['nl-nl multi-rate paid']);

        self::assertSame('-1', $xpath->evaluate('string(//cac:InvoiceLine[cbc:ID="3"]/cbc:InvoicedQuantity)'));
        self::assertSame('-1.65', $xpath->evaluate('string(//cac:InvoiceLine[cbc:ID="3"]/cbc:LineExtensionAmount)'));
        self::assertSame('1.65', $xpath->evaluate('string(//cac:InvoiceLine[cbc:ID="3"]/cac:Price/cbc:PriceAmount)'));
        self::assertSame('8.265', $xpath->evaluate('string(//cac:InvoiceLine[cbc:ID="1"]/cac:Price/cbc:PriceAmount)'));
        self::assertSame('28.00', $xpath->evaluate('string(//cac:LegalMonetaryTotal/cbc:PrepaidAmount)'));
        self::assertSame('0.00', $xpath->evaluate('string(//cac:LegalMonetaryTotal/cbc:PayableAmount)'));
        self::assertSame(0.0, $xpath->evaluate('count(//cac:PaymentMeans)'));
    }

    public function testACreditNoteReferencesTheInvoiceWithPositiveAmounts(): void
    {
        $xpath = $this->xpath(EInvoiceScenarios::all()['nl-nl credit note']);

        self::assertSame('381', $xpath->evaluate('string(/cn:CreditNote/cbc:CreditNoteTypeCode)'));
        self::assertSame('2027-00001', $xpath->evaluate('string(//cac:BillingReference/cac:InvoiceDocumentReference/cbc:ID)'));
        self::assertSame('2', $xpath->evaluate('string(//cac:CreditNoteLine[cbc:ID="1"]/cbc:CreditedQuantity)'));
        self::assertSame('28.00', $xpath->evaluate('string(//cac:LegalMonetaryTotal/cbc:TaxInclusiveAmount)'));
    }

    public function testASellerWithoutTaxNamesItsTaxNumberAndWhyNoTaxIsCharged(): void
    {
        $xpath = $this->xpath(EInvoiceScenarios::all()['nl-nl seller without tax']);

        self::assertSame('NL123456789B01', $xpath->evaluate('string(//cac:AccountingSupplierParty//cac:PartyTaxScheme/cbc:CompanyID)'));
        self::assertSame('E', $xpath->evaluate('string(//cac:TaxSubtotal/cac:TaxCategory/cbc:ID)'));
        self::assertSame('yiggle_hive.commerce.invoice.no_vat', $xpath->evaluate('string(//cac:TaxSubtotal/cac:TaxCategory/cbc:TaxExemptionReason)'));
    }

    public function testAReverseChargeCarriesItsVatexCode(): void
    {
        $xpath = $this->xpath(EInvoiceScenarios::all()['nl-be reverse charge']);

        self::assertSame('VATEX-EU-AE', $xpath->evaluate('string(//cac:TaxSubtotal/cac:TaxCategory/cbc:TaxExemptionReasonCode)'));
        self::assertSame('0208', $xpath->evaluate('string(//cac:AccountingCustomerParty//cbc:EndpointID/@schemeID)'));
        self::assertSame('0455566636', $xpath->evaluate('string(//cac:AccountingCustomerParty//cbc:EndpointID)'));
    }

    private function xpath(InvoiceInterface $invoice): \DOMXPath
    {
        $dom = new \DOMDocument();
        $dom->loadXML($this->writer()->write($this->factory()->create($invoice, 'en')));
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('inv', 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2');
        $xpath->registerNamespace('cn', 'urn:oasis:names:specification:ubl:schema:xsd:CreditNote-2');
        $xpath->registerNamespace('cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
        $xpath->registerNamespace('cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');

        return $xpath;
    }

    private function factory(): EInvoiceDocumentFactory
    {
        $renderer = self::createStub(InvoiceRendererInterface::class);
        $renderer->method('render')->willReturn(new RenderedInvoice('%PDF-copy', 'application/pdf', 'invoice.pdf'));

        return new EInvoiceDocumentFactory($renderer, new IdentityTranslator());
    }

    private function writer(): PeppolBisUblWriter
    {
        return new PeppolBisUblWriter(new UblPartyWriter(), new UblLinesWriter());
    }

    private function save(InvoiceInterface $invoice, string $xml): void
    {
        $dir = getenv('HIVE_EINVOICE_SCENARIO_DIR');
        if (! \is_string($dir) || $dir === '') {
            return;
        }
        $kind = $invoice->getType() === InvoiceType::CreditNote ? 'creditnote' : 'invoice';
        file_put_contents($dir . '/' . $kind . '-' . md5($xml) . '.xml', $xml);
    }
}

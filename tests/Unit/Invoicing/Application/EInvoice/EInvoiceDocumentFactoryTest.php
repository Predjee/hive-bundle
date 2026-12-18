<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\EInvoice;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Yiggle\Hive\Invoicing\Application\EInvoice\EInvoiceDocumentFactory;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceRendererInterface;
use Yiggle\Hive\Invoicing\Application\Invoice\RenderedInvoice;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoicePaymentAccount;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Tests\Support\Invoicing\EInvoiceScenarios;
use Yiggle\Hive\Tests\Support\Invoicing\ScenarioInvoice;

final class EInvoiceDocumentFactoryTest extends TestCase
{
    public function testWithoutTheBuyersReferenceTheOrderNumberIsTheBuyerReference(): void
    {
        $submission = self::createStub(SubmissionInterface::class);
        $submission->method('getReference')->willReturn('HV-7Q2K');
        $order = self::createStub(OrderInterface::class);
        $order->method('getSubmission')->willReturn($submission);
        $invoice = new ScenarioInvoice(EInvoiceScenarios::dutchSeller(), [
            ...EInvoiceScenarios::dutchBuyer(),
            'reference' => ' ',
        ], EInvoiceScenarios::multiRate(), order: $order);

        self::assertSame('HV-7Q2K', $this->factory()->create($invoice, 'en')->header->buyerReference);
    }

    public function testTaxIsSummedPerCategoryAndRateAndAnExemptPriceSaysWhy(): void
    {
        $invoice = new ScenarioInvoice(EInvoiceScenarios::dutchSeller(), EInvoiceScenarios::dutchBuyer(), [
            ...EInvoiceScenarios::multiRate(),
            EInvoiceScenarios::line('Lesson', 1, 5000, 0, 'E', 0, 'exempt'),
        ]);

        $subtotals = $this->factory()->create($invoice, 'en')->lines->taxSubtotals;

        self::assertSame([['S', 210000, 1488, 312], ['S', 90000, 917, 83], ['E', 0, 5000, 0]], array_map(
            static fn (\Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceTaxSubtotal $subtotal): array => [$subtotal->category, $subtotal->ratePpm, $subtotal->taxableMinor, $subtotal->taxMinor],
            $subtotals,
        ));
        self::assertSame('yiggle_hive.commerce.invoice.exempt', $subtotals[2]->exemptionReason);
    }

    public function testAnInvoiceThatAsksForMoneyNamesTheAccountAndOnlyAPdfTravelsAlong(): void
    {
        $invoice = new ScenarioInvoice(EInvoiceScenarios::dutchSeller(), EInvoiceScenarios::dutchBuyer(), EInvoiceScenarios::multiRate(), amountDueMinor: 2800);

        $document = $this->factory('text/html')->create($invoice, 'en');

        self::assertNull($document->copy);
        self::assertSame(EInvoicePaymentAccount::SEPA_CREDIT_TRANSFER, $document->payment?->account?->meansCode);
        self::assertSame('NL91ABNA0417164300', $document->payment->account->id);
        self::assertSame(0, $document->prepaidMinor());
    }

    private function factory(string $mimeType = 'application/pdf'): EInvoiceDocumentFactory
    {
        $renderer = self::createStub(InvoiceRendererInterface::class);
        $renderer->method('render')->willReturn(new RenderedInvoice('copy', $mimeType, 'invoice'));

        return new EInvoiceDocumentFactory($renderer, new IdentityTranslator());
    }
}

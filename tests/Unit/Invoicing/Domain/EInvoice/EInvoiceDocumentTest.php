<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Domain\EInvoice;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Invoicing\Domain\EInvoice\BuyerElectronicAddresses;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDocument;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceGap;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceHeader;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceIdentifier;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceLine;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceLines;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceParty;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoicePayment;
use Yiggle\Hive\Tests\Support\Invoicing\EInvoiceScenarios;

final class EInvoiceDocumentTest extends TestCase
{
    public function testACompleteDocumentHasNoGaps(): void
    {
        self::assertTrue($this->document()->isComplete());
    }

    public function testACreditNoteAsksForNoPayment(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new EInvoiceDocument(
            EInvoiceHeader::creditNote('2027-00002', '2027-00001', new \DateTimeImmutable('2027-03-05'), 'EUR', 'PO-4711'),
            EInvoiceParty::seller(EInvoiceScenarios::dutchSeller()),
            EInvoiceParty::buyer(EInvoiceScenarios::dutchBuyer()),
            new EInvoiceLines([], []),
            new EInvoicePayment(100, new \DateTimeImmutable('2027-03-15'), 'RF18', null),
        );
    }

    public function testAnInvoiceWithoutBuyerAddressReferenceOrAccountSaysWhy(): void
    {
        $buyer = EInvoiceParty::buyer([
            ...EInvoiceScenarios::dutchBuyer(),
            'street' => null,
            'reference' => null,
            'taxId' => null,
            'chamberOfCommerceNumber' => null,
        ]);
        $document = $this->document(buyer: $buyer, buyerReference: null, payment: new EInvoicePayment(100, new \DateTimeImmutable('2027-03-15'), 'RF18', null));

        self::assertSame([
            EInvoiceGap::BuyerAddressIncomplete,
            EInvoiceGap::BuyerElectronicAddressMissing,
            EInvoiceGap::BuyerReferenceMissing,
            EInvoiceGap::PaymentAccountMissing,
        ], $document->gaps());
    }

    public function testASellerWithoutElectronicAddressOrTaxNumberAndALineWithoutCategorySayWhy(): void
    {
        $seller = EInvoiceParty::seller([
            ...EInvoiceScenarios::dutchSeller(),
            'taxNumber' => null,
            'electronicAddress' => null,
        ]);
        $lines = [EInvoiceLine::of('Old line', 1, 'C62', 100, null, 0)];

        self::assertSame([
            EInvoiceGap::SellerElectronicAddressMissing,
            EInvoiceGap::SellerTaxNumberMissing,
            EInvoiceGap::TaxCategoryUnknown,
        ], $this->document(seller: $seller, lines: $lines)->gaps());
    }

    public function testAReverseChargeNeedsTheBuyersVatNumberAndOutsideTheScopeNoneIsNamed(): void
    {
        $buyer = EInvoiceParty::buyer([
            ...EInvoiceScenarios::belgianBuyer(),
            'taxId' => null,
        ]);
        $seller = EInvoiceParty::seller([
            ...EInvoiceScenarios::dutchSeller(),
            'taxNumber' => null,
        ]);

        self::assertContains(EInvoiceGap::BuyerTaxNumberMissing, $this->document(buyer: $buyer, lines: [EInvoiceLine::of('Advice', 1, 'C62', 100, 'AE', 0)])->gaps());
        $outside = $this->document(seller: $seller, lines: [EInvoiceLine::of('Advice', 1, 'C62', 100, 'O', 0)]);
        self::assertFalse($outside->lines->namesVatNumbers());
        self::assertNotContains(EInvoiceGap::SellerTaxNumberMissing, $outside->gaps());
    }

    public function testANegativeLineHasANegativeQuantityAndItsPriceIsRoundedHalfUp(): void
    {
        $discount = EInvoiceLine::of('Discount', 3, 'C62', -100, 'S', 210000);

        self::assertSame(-3, $discount->quantity);
        self::assertSame(33, $discount->netPriceMinor(0));
        self::assertSame(3333, $discount->netPriceMinor(2));
        self::assertSame(1, EInvoiceLine::of('Fee', 0, 'C62', 500, 'S', 210000)->quantity);
    }

    public function testABuyerIsLookedUpByRegistrationFirstThenByVatNumber(): void
    {
        $toStrings = static fn (array $ids): array => array_map(static fn (EInvoiceIdentifier $id): string => $id->toString(), $ids);

        self::assertSame(['0208:0455566636', '9925:BE0455566636'], $toStrings(BuyerElectronicAddresses::candidates('BE', 'BE0455566636', null)));
        self::assertSame(['0106:30123456', '9944:NL987654321B01'], $toStrings(BuyerElectronicAddresses::candidates('NL', 'NL987654321B01', '3012 3456')));
        self::assertSame(['9930:DE123456789'], $toStrings(BuyerElectronicAddresses::candidates('DE', 'DE123456789', null)));
        self::assertSame([], BuyerElectronicAddresses::candidates('US', '12-3456789', null));
    }

    /**
     * @param list<EInvoiceLine>|null $lines
     */
    private function document(?EInvoiceParty $seller = null, ?EInvoiceParty $buyer = null, ?string $buyerReference = 'PO-4711', ?EInvoicePayment $payment = null, ?array $lines = null): EInvoiceDocument
    {
        return new EInvoiceDocument(
            EInvoiceHeader::invoice('2027-00001', new \DateTimeImmutable('2027-03-01'), 'EUR', $buyerReference),
            $seller ?? EInvoiceParty::seller(EInvoiceScenarios::dutchSeller()),
            $buyer ?? EInvoiceParty::buyer(EInvoiceScenarios::dutchBuyer()),
            new EInvoiceLines($lines ?? [EInvoiceLine::of('Ticket', 1, 'C62', 1000, 'S', 210000)], []),
            $payment,
        );
    }
}

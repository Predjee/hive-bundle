<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Domain\Model;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Invoicing\Domain\Model\EpcCreditTransfer;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;

final class EpcCreditTransferTest extends TestCase
{
    public function testACreditorReferenceGoesIntoTheStructuredField(): void
    {
        $transfer = EpcCreditTransfer::forInvoice($this->invoice(reference: 'RF18 5390 0754 7034', bic: 'abnanl2a'));

        self::assertSame(
            "BCD\n002\n1\nSCT\nABNANL2A\nYiggle B.V.\nNL91ABNA0417164300\nEUR1234.05\n\nRF18539007547034\n",
            $transfer?->payload(),
        );
    }

    public function testAnyOtherReferenceGoesIntoTheTextAsPrinted(): void
    {
        $transfer = EpcCreditTransfer::forInvoice($this->invoice(iban: 'BE68 5390 0754 7034', reference: '+++090/9337/55493+++'));

        self::assertSame(
            "BCD\n002\n1\nSCT\n\nYiggle B.V.\nBE68539007547034\nEUR1234.05\n\n\n+++090/9337/55493+++",
            $transfer?->payload(),
        );
    }

    public function testAnRfLookalikeWithWrongCheckDigitsIsText(): void
    {
        $payload = (string) EpcCreditTransfer::forInvoice($this->invoice(reference: 'RF19 5390 0754 7034'))?->payload();

        self::assertStringEndsWith("\n\n\nRF19 5390 0754 7034", $payload);
    }

    public function testALongNameIsCutToSeventyCharacters(): void
    {
        $payload = (string) EpcCreditTransfer::forInvoice($this->invoice(name: str_repeat('é', 80)))?->payload();

        self::assertSame(str_repeat('é', 70), explode("\n", $payload)[5]);
    }

    /**
     * @return iterable<string, array{string, ?string, ?string, int}>
     */
    public static function outsideTheStandard(): iterable
    {
        yield 'not in euro' => ['USD', 'NL91 ABNA 0417 1643 00', 'Yiggle B.V.', 123405];
        yield 'an IBAN outside SEPA' => ['EUR', 'TR33 0006 1005 1978 6457 8413 26', 'Yiggle B.V.', 123405];
        yield 'no IBAN' => ['EUR', null, 'Yiggle B.V.', 123405];
        yield 'no account holder' => ['EUR', 'NL91 ABNA 0417 1643 00', null, 123405];
        yield 'nothing due' => ['EUR', 'NL91 ABNA 0417 1643 00', 'Yiggle B.V.', 0];
        yield 'more than a code can carry' => ['EUR', 'NL91 ABNA 0417 1643 00', 'Yiggle B.V.', 100_000_000_000];
    }

    #[DataProvider('outsideTheStandard')]
    public function testNoCodeOutsideWhatTheStandardCovers(string $currency, ?string $iban, ?string $name, int $amountMinor): void
    {
        self::assertNull(EpcCreditTransfer::forInvoice($this->invoice($currency, $iban, $name, $amountMinor)));
    }

    public function testNoCodeWithoutAPaymentReference(): void
    {
        self::assertNull(EpcCreditTransfer::forInvoice($this->invoice(reference: null)));
    }

    private function invoice(
        string $currency = 'EUR',
        ?string $iban = 'NL91 ABNA 0417 1643 00',
        ?string $name = 'Yiggle B.V.',
        int $amountMinor = 123405,
        ?string $reference = 'RF18 5390 0754 7034',
        ?string $bic = null,
    ): InvoiceInterface {
        $invoice = self::createStub(InvoiceInterface::class);
        $invoice->method('getCurrency')->willReturn($currency);
        $invoice->method('getAmountDueMinor')->willReturn($amountMinor);
        $invoice->method('getPaymentReference')->willReturn($reference);
        $invoice->method('getSeller')->willReturn([
            'companyName' => $name,
            'address' => null,
            'postalCode' => null,
            'city' => null,
            'country' => 'NL',
            'taxNumber' => null,
            'chamberOfCommerceNumber' => null,
            'iban' => $iban,
            'bic' => $bic,
            'email' => null,
            'chargesTax' => true,
        ]);

        return $invoice;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Ordering\Application\PaymentReference;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Ordering\Application\PaymentReference\Scheme\BelgianStructuredCommunication;
use Yiggle\Hive\Ordering\Application\PaymentReference\Scheme\CreditorReference;
use Yiggle\Hive\Ordering\Application\PaymentReference\Scheme\InvoiceNumberReference;

final class PaymentReferenceSchemeTest extends TestCase
{
    #[DataProvider('creditorReferences')]
    public function testACreditorReferenceCarriesIsoCheckDigits(string $invoiceNumber, string $reference): void
    {
        $scheme = new CreditorReference();

        self::assertSame($reference, $scheme->reference($invoiceNumber));
        self::assertTrue($scheme->isValid($reference));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function creditorReferences(): iterable
    {
        yield 'the ISO 11649 example' => ['539007547034', 'RF18 5390 0754 7034'];
        yield 'letters and a dash' => ['INV-2027-00001', 'RF71 INV2 0270 0001'];
    }

    public function testACreditorReferenceWithAWrongCheckIsRefused(): void
    {
        $scheme = new CreditorReference();

        self::assertFalse($scheme->isValid('RF19 5390 0754 7034'));
        self::assertFalse($scheme->isValid('XX18 5390 0754 7034'));
    }

    public function testAnInvoiceNumberTooLongForACreditorReferenceIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new CreditorReference()->reference(str_repeat('9', 22));
    }

    #[DataProvider('structuredCommunications')]
    public function testAStructuredCommunicationIsTheNumberModulo97(string $invoiceNumber, string $reference): void
    {
        $scheme = new BelgianStructuredCommunication();

        self::assertSame($reference, $scheme->reference($invoiceNumber));
        self::assertTrue($scheme->isValid($reference));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function structuredCommunications(): iterable
    {
        yield 'year and sequence' => ['2027-00001', '+++020/2700/00171+++'];
        yield 'a multiple of 97 checks with 97' => ['97', '+++000/0000/09797+++'];
    }

    public function testAStructuredCommunicationWithAWrongCheckIsRefused(): void
    {
        self::assertFalse(new BelgianStructuredCommunication()->isValid('+++020/2700/00172+++'));
    }

    public function testAnInvoiceNumberWithTooManyDigitsForAStructuredCommunicationIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new BelgianStructuredCommunication()->reference('2027-000000001');
    }

    public function testTheInvoiceNumberIsItsOwnReference(): void
    {
        self::assertSame('2027-00001', new InvoiceNumberReference()->reference('2027-00001'));
    }
}

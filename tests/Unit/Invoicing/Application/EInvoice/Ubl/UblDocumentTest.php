<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\EInvoice\Ubl;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Invoicing\Application\EInvoice\Ubl\UblDocument;

final class UblDocumentTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function customerTexts(): iterable
    {
        yield 'markup' => ['<b>Acme</b> & "Sons" ]]>', '<b>Acme</b> & "Sons" ]]>'];
        yield 'control characters' => ["Acme\x01\x0B\x1F Ltd", 'Acme Ltd'];
        yield 'line breaks and tabs' => ["Main Street 1\r\n\tBack", "Main Street 1\r\n\tBack"];
        yield 'broken UTF-8' => ["Caf\xC3", 'Caf?'];
    }

    #[DataProvider('customerTexts')]
    public function testAnyCustomerTextKeepsTheDocumentWellFormed(string $text, string $written): void
    {
        $document = new UblDocument('Invoice', 'EUR');
        $document->value($document->root, 'Note', $text);

        $read = new \DOMDocument();
        self::assertTrue($read->loadXML($document->xml()));
        self::assertSame($written, $read->getElementsByTagNameNS('*', 'Note')->item(0)?->textContent);
    }
}

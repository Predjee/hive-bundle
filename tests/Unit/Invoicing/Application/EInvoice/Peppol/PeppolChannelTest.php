<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\EInvoice\Peppol;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Yiggle\Hive\Invoicing\Application\EInvoice\Peppol\PeppolAccessPoints;
use Yiggle\Hive\Invoicing\Application\EInvoice\Peppol\PeppolChannel;
use Yiggle\Hive\Invoicing\Application\EInvoice\Ubl\PeppolBisUblWriter;
use Yiggle\Hive\Invoicing\Application\EInvoice\Ubl\UblLinesWriter;
use Yiggle\Hive\Invoicing\Application\EInvoice\Ubl\UblPartyWriter;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDocument;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceHeader;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceLine;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceLines;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceParty;
use Yiggle\Hive\Tests\Support\Invoicing\EInvoiceScenarios;
use Yiggle\Hive\Tests\Support\Invoicing\FakePeppolAccessPoint;

final class PeppolChannelTest extends TestCase
{
    public function testABuyerIsReachedAtTheFirstAddressThatReceivesTheDocument(): void
    {
        $accessPoint = new FakePeppolAccessPoint(['9944:NL987654321B01']);

        $route = $this->channel($accessPoint)->reach($this->document());

        self::assertSame('peppol', $route?->channel);
        self::assertSame('9944:NL987654321B01', $route->recipient->toString());
        self::assertSame(['0106:30123456', '9944:NL987654321B01'], $accessPoint->asked);
    }

    public function testABuyerOnNoAddressIsNotReachedAndWhilePeppolIsOffNobodyIsAsked(): void
    {
        $accessPoint = new FakePeppolAccessPoint([]);

        self::assertNull($this->channel($accessPoint)->reach($this->document()));
        self::assertNull($this->channel($accessPoint, enabled: false)->reach($this->document()));
        self::assertCount(2, $accessPoint->asked);
    }

    public function testTheDocumentGoesToTheAddressTheBuyerWasFoundAt(): void
    {
        $accessPoint = new FakePeppolAccessPoint(['9944:NL987654321B01']);
        $channel = $this->channel($accessPoint);
        $document = $this->document();

        $channel->send($document, $channel->reach($document) ?? self::fail('Not reached.'), 'invoice-1');

        self::assertStringContainsString('<cbc:EndpointID schemeID="9944">NL987654321B01</cbc:EndpointID>', (string) $accessPoint->sent);
    }

    private function channel(FakePeppolAccessPoint $accessPoint, bool $enabled = true): PeppolChannel
    {
        $accessPoints = new PeppolAccessPoints(new ServiceLocator([
            'fake' => static fn (): FakePeppolAccessPoint => $accessPoint,
        ]), $enabled, 'fake');

        return new PeppolChannel($accessPoints, new PeppolBisUblWriter(new UblPartyWriter(), new UblLinesWriter()));
    }

    private function document(): EInvoiceDocument
    {
        return new EInvoiceDocument(
            EInvoiceHeader::invoice('2027-00001', new \DateTimeImmutable('2027-03-01'), 'EUR', 'PO-4711'),
            EInvoiceParty::seller(EInvoiceScenarios::dutchSeller()),
            EInvoiceParty::buyer(EInvoiceScenarios::dutchBuyer()),
            new EInvoiceLines([EInvoiceLine::of('Ticket', 1, 'C62', 1000, 'S', 210000)], []),
        );
    }
}

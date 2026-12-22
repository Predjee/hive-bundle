<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\Invoice;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceDocument;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBodyMode;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Tests\Support\Invoicing\EInvoiceScenarios;
use Yiggle\Hive\Tests\Support\Invoicing\ScenarioInvoice;

final class InvoiceDocumentExemptTaxTest extends TestCase
{
    /**
     * @return iterable<string, array{InvoiceInterface, bool}>
     */
    public static function invoices(): iterable
    {
        $all = EInvoiceScenarios::all();
        yield 'only exempt' => [$all['nl-nl exempt'], true];
        yield 'exempt beside a taxed line' => [new ScenarioInvoice(EInvoiceScenarios::dutchSeller(), EInvoiceScenarios::dutchBuyer(), [
            EInvoiceScenarios::line('Ticket', 1, 1000, 210, 'S', 210000),
            EInvoiceScenarios::line('Lesson', 1, 5000, 0, 'E', 0, 'exempt'),
        ]), true];
        yield 'zero rate' => [$all['nl-nl zero rate'], false];
        yield 'reverse charge' => [$all['nl-be reverse charge'], false];
        yield 'seller without tax' => [$all['nl-nl seller without tax'], false];
    }

    #[DataProvider('invoices')]
    public function testOnlyAnExemptPriceOfASellerChargingTaxIsExplained(InvoiceInterface $invoice, bool $exempt): void
    {
        $view = new InvoiceDocument(new MoneyFormatter(), new IdentityTranslator(), 'en')->view($invoice, 'en', InvoiceBodyMode::EveryLine);

        self::assertSame($exempt, $view->tax->exempt);
    }
}

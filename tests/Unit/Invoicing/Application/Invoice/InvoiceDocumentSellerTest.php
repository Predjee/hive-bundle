<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\Invoice;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceDocument;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBodyMode;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Tests\Support\Invoicing\EInvoiceScenarios;
use Yiggle\Hive\Tests\Support\Invoicing\ScenarioInvoice;

final class InvoiceDocumentSellerTest extends TestCase
{
    public function testThePdfShowsTheSellersTaxNumberOnlyWhileItChargesTax(): void
    {
        $document = new InvoiceDocument(new MoneyFormatter(), new IdentityTranslator(), 'en');
        $view = static fn (bool $chargesTax): ?string => $document->view(
            new ScenarioInvoice([
                ...EInvoiceScenarios::dutchSeller(),
                'chargesTax' => $chargesTax,
            ], EInvoiceScenarios::dutchBuyer(), EInvoiceScenarios::multiRate()),
            'en',
            InvoiceBodyMode::EveryLine,
        )->seller->taxNumber;

        self::assertSame('NL123456789B01', $view(true));
        self::assertNull($view(false));
    }
}

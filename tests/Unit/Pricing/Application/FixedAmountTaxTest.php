<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Pricing\Application;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Tests\Support\Payment\InMemoryFormPaymentSettings;
use Yiggle\Hive\Tests\Support\Tax\VatFormFixture;

final class FixedAmountTaxTest extends TestCase
{
    use VatFormFixture;

    public function testAFixedAmountAtTheStandardRateHoldsItsTax(): void
    {
        $receipt = $this->receipt(TaxCategory::Standard, false);

        self::assertSame(1250, $receipt->getTotalMinor());
        self::assertSame(217, $receipt->getVatMinor());
        self::assertSame(1033, $receipt->getSubtotalMinor());
    }

    public function testAFixedAmountExcludingTaxGetsItAdded(): void
    {
        $receipt = $this->receipt(TaxCategory::Standard, true);

        self::assertSame(1513, $receipt->getTotalMinor());
        self::assertSame(1250, $receipt->getSubtotalMinor());
    }

    public function testAnExemptFixedAmountCarriesNoTaxButSaysWhy(): void
    {
        $receipt = $this->receipt(TaxCategory::Exempt, false);
        $line = $receipt->getLines()[0];

        self::assertSame(1250, $receipt->getTotalMinor());
        self::assertSame(0, $receipt->getVatMinor());
        self::assertCount(1, $line->vatParts);
        self::assertSame(TaxCategory::Exempt, $line->vatParts[0]->tax->category);
    }

    public function testAFixedAmountWithoutARateCarriesNoTax(): void
    {
        $receipt = $this->receipt(null, false);

        self::assertSame(1250, $receipt->getTotalMinor());
        self::assertSame([], $receipt->getLines()[0]->vatParts);
    }

    private function receipt(?TaxCategory $category, bool $excludesTax): ReceiptInterface
    {
        $form = new Form('fixed');
        $settings = InMemoryFormPaymentSettings::with($form, new PaymentSettings(fixedAmount: '12.50')->withFixedAmountTax($category, $excludesTax));

        return $this->calculator($settings)->getReceipt($form, []);
    }
}

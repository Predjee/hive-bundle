<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Pricing\Application;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\Vat\VatPart;
use Yiggle\Hive\Pricing\Application\PricedAmount;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shared\Domain\Tax\TaxDecision;
use Yiggle\Hive\Shared\Domain\Tax\TaxJurisdiction;
use Yiggle\Hive\Shared\Domain\Tax\TaxScheme;

final class PricedAmountTest extends TestCase
{
    public function testWhatAnotherAmountWouldBeToTheSameCustomer(): void
    {
        $part = new VatPart(new TaxDecision(TaxCategory::Standard, 210_000, TaxJurisdiction::country('NL'), TaxScheme::Origin), 1210, 210);

        self::assertSame(2000, new PricedAmount(1210, [$part], true)->likewise(2000));
        self::assertSame(2420, new PricedAmount(1210, [$part], false)->likewise(2000), 'Prices without tax get it added.');
        self::assertSame(2000, new PricedAmount(1000, [], false)->likewise(2000));
        self::assertNull(new PricedAmount(1000, [$part], false, 1000)->likewise(2000), 'The tax went off, and how much of the other is unknown.');
        self::assertNull(new PricedAmount(1210, [$part], true)->likewise(null));
    }
}

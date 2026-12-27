<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Bridge;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Yiggle\HiveStripe\StripeAmount;

final class StripeAmountTest extends TestCase
{
    #[TestWith([1250, 'EUR', 1250])]
    #[TestWith([1250, 'JPY', 1250])]
    #[TestWith([1250, 'KWD', 1250])]
    #[TestWith([1250, 'HUF', 125000])]
    public function testAnAmountIsCountedTheWayStripeDoes(int $minor, string $currency, int $stripe): void
    {
        self::assertSame([$stripe, $minor], [StripeAmount::of($minor, $currency), StripeAmount::toMinor($stripe, $currency)]);
    }
}

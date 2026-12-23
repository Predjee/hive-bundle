<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Infrastructure\AttributeType;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\Decimal;

final class DecimalTest extends TestCase
{
    public function testADecimalIsStoredAsAWholeNumberAtItsScale(): void
    {
        self::assertSame(1250, Decimal::scaled('12.5', 2));
        self::assertSame(1250, Decimal::scaled('12,50', 2));
        self::assertSame(-5, Decimal::scaled(-0.05, 2));
        self::assertSame(1200, Decimal::scaled(12, 2));
    }

    public function testMoreDecimalsThanTheScaleAreRefused(): void
    {
        $this->expectException(InvalidAttributeInput::class);

        Decimal::scaled('1.234', 2);
    }

    public function testAValueTimesAFactorMustStayWhole(): void
    {
        self::assertSame(1_250_000, Decimal::times('1.25', 1_000_000));
        self::assertSame(254_000, Decimal::times('10', 25_400));

        $this->expectException(InvalidAttributeInput::class);
        Decimal::times('0.0001', 1_000);
    }

    public function testTheTextKeepsTheMinimumDecimals(): void
    {
        self::assertSame('12.50', Decimal::text(1250, 2, 2));
        self::assertSame('12.5', Decimal::text(1250, 2));
        self::assertSame('-0.05', Decimal::text(-5, 2));
        self::assertSame('7', Decimal::text(700, 2));
    }

    public function testNoNumberIsRefused(): void
    {
        $this->expectException(InvalidAttributeInput::class);

        Decimal::scaled('12 kg', 2);
    }
}

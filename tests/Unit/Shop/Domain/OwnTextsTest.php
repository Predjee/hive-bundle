<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shop\Domain;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shop\Domain\OwnTexts;

final class OwnTextsTest extends TestCase
{
    /**
     * Three mugs for the price of two are two lines, and each keeps the names of its own units.
     */
    public function testEachPartOfTheUnitsHasItsOwnTexts(): void
    {
        $texts = OwnTexts::each(['Emma', '2024', '2024']);

        self::assertSame(['Emma', '2024'], $texts->part(0, 2)->lines());
        self::assertSame(['2024'], $texts->part(2, 1)->lines());
        self::assertSame([], new OwnTexts()->part(0, 3)->lines());
    }

    public function testUnitsWithoutATextGoFirstWhenThereAreFewer(): void
    {
        self::assertSame(['Emma'], OwnTexts::each(['', 'Emma'])->fittedTo(1)->perUnit());
        self::assertSame(['Emma', '', ''], OwnTexts::each(['', 'Emma'])->fittedTo(3)->perUnit());
    }
}

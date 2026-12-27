<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Warehouse;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Warehouse\Application\Places\Code128;

final class Code128Test extends TestCase
{
    /**
     * Read back with the table of the standard: start B, the characters, the check digit and the stop.
     */
    public function testACodeReadsBackWithItsCheckDigit(): void
    {
        $bars = Code128::bars('PJJ123C');
        $units = str_repeat('0', 11 * 9 + 13);
        foreach ($bars as [$at, $width]) {
            $units = substr_replace($units, str_repeat('1', $width), $at, $width);
        }

        // Check digit 55: the well known example has 54, because it starts in set A.
        self::assertSame([110, 2], end($bars));
        self::assertSame('11010010000', substr($units, 0, 11));
        self::assertSame('11101000110', substr($units, -24, 11));
        self::assertSame('1100011101011', substr($units, -13));
    }

    public function testWhatItCannotWriteHasNoBars(): void
    {
        self::assertSame([], Code128::bars('SCHAP É'));
        self::assertSame([], Code128::bars(''));
    }
}

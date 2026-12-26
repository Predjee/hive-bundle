<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Submission\Application\Export;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Submission\Application\Export\CsvNotation;
use Yiggle\Hive\Submission\Application\Export\ExportAmount;

final class CsvNotationTest extends TestCase
{
    #[TestWith(['nl', ';', '1250,50'])]
    #[TestWith(['de', ';', '1250,50'])]
    #[TestWith(['en', ',', '1250.50'])]
    public function testASpreadsheetInTheEditorsLanguageReadsAmountsAsNumbers(string $locale, string $separator, string $amount): void
    {
        $notation = CsvNotation::of($locale);

        self::assertSame($separator, $notation->separator);
        self::assertSame($amount, new ExportAmount(125050, Currency::of('EUR'))->format($notation->decimalPoint));
    }
}

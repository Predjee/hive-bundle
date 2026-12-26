<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Export;

/**
 * How a spreadsheet in the editor's language expects a CSV: with a decimal comma the columns are apart by a semicolon.
 *
 * @internal
 */
final readonly class CsvNotation
{
    private function __construct(
        public string $decimalPoint,
        public string $separator,
    ) {
    }

    public static function of(string $locale): self
    {
        $point = new \NumberFormatter($locale, \NumberFormatter::DECIMAL)->getSymbol(\NumberFormatter::DECIMAL_SEPARATOR_SYMBOL);

        return $point === ',' ? new self(',', ';') : new self('.', ',');
    }
}

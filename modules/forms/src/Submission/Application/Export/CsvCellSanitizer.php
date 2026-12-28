<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Export;

/**
 * @internal Prevents spreadsheet applications from interpreting exported text as formulas.
 */
final readonly class CsvCellSanitizer
{
    /**
     * Excel also reads the full-width forms of = + - @ as formula starts.
     */
    private const string FORMULA_START = '/^[=+\-@\t\r\x{FF1D}\x{FF0B}\x{FF0D}\x{FF20}]/u';

    /**
     * A number below zero starts no formula, and with a mark before it a spreadsheet leaves it out of the sum.
     */
    private const string NEGATIVE_NUMBER = '/^-\d+([.,]\d+)?$/D';

    public function sanitize(string $value): string
    {
        return preg_match(self::FORMULA_START, $value) === 1 && preg_match(self::NEGATIVE_NUMBER, $value) !== 1 ? "'" . $value : $value;
    }
}

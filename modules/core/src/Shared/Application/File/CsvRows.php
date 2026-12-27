<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\File;

/**
 * Reads what a spreadsheet saved. It takes a comma, semicolon or tab, whichever the header uses most, as spreadsheets save with the separator of
 * their language, and the letters of older ones.
 *
 * @internal
 */
final readonly class CsvRows
{
    public const string BOM = "\u{FEFF}";

    private const array SEPARATORS = [',', ';', "\t"];

    /**
     * @return iterable<list<string>> the header first; empty lines are left out
     *
     * @throws \RuntimeException when it cannot be opened
     */
    public static function read(string $path): iterable
    {
        $stream = @fopen($path, 'r');
        if ($stream === false) {
            throw new \RuntimeException('The file cannot be opened.');
        }
        try {
            $first = (string) fgets($stream);
            $first = str_starts_with($first, self::BOM) ? substr($first, \strlen(self::BOM)) : $first;
            $separator = self::separator($first);
            yield array_map(static fn (?string $cell): string => trim(self::text($cell)), str_getcsv(rtrim($first, "\r\n"), $separator, '"', ''));
            while (($row = fgetcsv($stream, null, $separator, '"', '')) !== false) {
                if ($row !== [null]) {
                    yield array_map(self::text(...), $row);
                }
            }
        } finally {
            fclose($stream);
        }
    }

    private static function separator(string $header): string
    {
        $counts = array_map(static fn (string $separator): int => substr_count($header, $separator), self::SEPARATORS);

        return self::SEPARATORS[array_search(max($counts), $counts, true)];
    }

    /**
     * Excel on Windows saves a plain CSV in the letters of Western Europe.
     */
    private static function text(?string $cell): string
    {
        return $cell === null || mb_check_encoding($cell, 'UTF-8') ? (string) $cell : mb_convert_encoding($cell, 'UTF-8', 'Windows-1252');
    }
}

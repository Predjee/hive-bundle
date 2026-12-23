<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Transfer;

use Yiggle\Hive\Catalog\Application\Transfer\CatalogFormatInterface;

/**
 * UTF-8 with a byte order mark, so spreadsheet programs read accents right. Reading takes a comma, semicolon or tab,
 * whichever the header uses most, as spreadsheets save with the separator of their language.
 *
 * @internal
 */
final readonly class CsvFormat implements CatalogFormatInterface
{
    private const string BOM = "\u{FEFF}";

    private const array SEPARATORS = [',', ';', "\t"];

    #[\Override]
    public static function key(): string
    {
        return 'csv';
    }

    #[\Override]
    public function mimeType(): string
    {
        return 'text/csv';
    }

    #[\Override]
    public function write(iterable $rows, $stream): void
    {
        fwrite($stream, self::BOM);
        foreach ($rows as $row) {
            fputcsv($stream, array_map(self::safe(...), $row), ',', '"', '');
        }
    }

    #[\Override]
    public function read(string $path): iterable
    {
        $stream = @fopen($path, 'r');
        if ($stream === false) {
            throw new \RuntimeException('The file cannot be opened.');
        }
        try {
            $first = (string) fgets($stream);
            $first = str_starts_with($first, self::BOM) ? substr($first, \strlen(self::BOM)) : $first;
            $separator = self::separator($first);
            yield array_map(static fn (?string $cell): string => trim((string) $cell), str_getcsv(rtrim($first, "\r\n"), $separator, '"', ''));
            while (($row = fgetcsv($stream, null, $separator, '"', '')) !== false) {
                if ($row !== [null]) {
                    yield array_map(static fn (?string $cell): string => (string) $cell, $row);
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
     * A cell a spreadsheet would run as a formula is written as text.
     */
    private static function safe(string $cell): string
    {
        return $cell !== '' && \in_array($cell[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($cell) ? "'" . $cell : $cell;
    }
}

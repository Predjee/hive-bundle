<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Transfer;

use Yiggle\Hive\Catalog\Application\Transfer\CatalogFormatInterface;
use Yiggle\Hive\Shared\Application\File\CsvRows;

/**
 * UTF-8 with a byte order mark, so spreadsheet programs read accents right.
 *
 * @internal
 */
final readonly class CsvFormat implements CatalogFormatInterface
{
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
        fwrite($stream, CsvRows::BOM);
        foreach ($rows as $row) {
            fputcsv($stream, array_map(self::safe(...), $row), ',', '"', '');
        }
    }

    #[\Override]
    public function read(string $path): iterable
    {
        return CsvRows::read($path);
    }

    /**
     * A cell a spreadsheet would run as a formula is written as text.
     */
    private static function safe(string $cell): string
    {
        return $cell !== '' && \in_array($cell[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($cell) ? "'" . $cell : $cell;
    }
}

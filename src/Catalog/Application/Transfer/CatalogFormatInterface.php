<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * A file format products are exported to and imported from. The catalogue decides the columns and the cells; a
 * format only writes rows of text to a stream and reads them back. CSV is shipped.
 *
 * @api
 */
#[AutoconfigureTag(self::TAG)]
interface CatalogFormatInterface
{
    public const string TAG = 'yiggle_hive.catalog.format';

    /**
     * Static, so duplicates are found when the container is compiled; also the file extension it reads.
     */
    public static function key(): string;

    public function mimeType(): string;

    /**
     * @param iterable<list<string>> $rows the header first
     * @param resource               $stream
     */
    public function write(iterable $rows, $stream): void;

    /**
     * @return iterable<list<string>> the header first
     *
     * @throws \RuntimeException when the file cannot be read as this format
     */
    public function read(string $path): iterable;
}

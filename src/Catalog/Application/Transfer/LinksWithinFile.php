<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer;

/**
 * Products of one file can link to each other in any order: a link to a product further down is written after all rows.
 *
 * @internal
 */
final readonly class LinksWithinFile
{
    private const array IDENTITY = [TransferColumn::SKU, TransferColumn::EXTERNAL_ID, TransferColumn::PARENT];

    /**
     * @param array<int, array<string, string>> $rows  cells by column key, by row number in the file
     * @param array<int, array<string, string>> $later the rows' links that have to wait, with what says which product it is
     */
    private function __construct(
        public array $rows,
        public array $later,
    ) {
    }

    /**
     * @param array<int, array<string, string>> $rows
     * @param array<string, TransferColumn>     $columns
     */
    public static function of(array $rows, array $columns): self
    {
        $linking = array_filter($columns, static fn (TransferColumn $column): bool => $column->shape->links !== null);
        $places = $linking === [] ? [] : self::places($rows);
        $later = [];
        foreach ($rows as $number => $cells) {
            $waiting = array_filter(array_intersect_key($cells, $linking), static fn (string $cell): bool => array_any(CellCodec::list($cell), static fn (string $key): bool => ($places[$key] ?? 0) >= $number));
            if ($waiting !== []) {
                $rows[$number] = array_diff_key($cells, $waiting);
                $later[$number] = array_intersect_key($cells, array_flip(self::IDENTITY)) + $waiting;
            }
        }

        return new self($rows, $later);
    }

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return list<string> what products and variants in the file can be linked by
     */
    public static function keys(array $rows): array
    {
        return array_map(strval(...), array_keys(self::places($rows)));
    }

    /**
     * @param array<int, array<string, string>> $rows
     *
     * @return array<array-key, int> row number by article number and external ID
     */
    private static function places(array $rows): array
    {
        $places = [];
        foreach ($rows as $number => $cells) {
            foreach ([TransferColumn::SKU, TransferColumn::EXTERNAL_ID] as $column) {
                if (($cells[$column] ?? '') !== '') {
                    $places[$cells[$column]] = $number;
                }
            }
        }

        return $places;
    }
}

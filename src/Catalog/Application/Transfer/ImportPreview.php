<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer;

/**
 * What an uploaded file holds, and which catalogue column each of its columns most likely is: the same key, as an
 * export writes it, or the same label as the admin shows it.
 *
 * @internal
 */
final readonly class ImportPreview
{
    private const int SAMPLE = 3;

    public function __construct(
        private CatalogColumns $columns,
    ) {
    }

    /**
     * @return array{headers: list<string>, rows: int, sample: list<list<string>>, mapping: list<string>, columns: list<array{key: string, label: string}>}
     */
    public function of(CatalogFormatInterface $format, string $path, string $userLocale): array
    {
        $headers = null;
        $rows = 0;
        $sample = [];
        foreach ($format->read($path) as $row) {
            if ($headers === null) {
                $headers = $row;
                continue;
            }
            ++$rows;
            if (\count($sample) < self::SAMPLE) {
                $sample[] = $row;
            }
        }
        $columns = $this->columns->all($userLocale);

        return [
            'headers' => $headers ?? [],
            'rows' => $rows,
            'sample' => $sample,
            'mapping' => array_map(static fn (string $header): string => self::match($header, $columns), $headers ?? []),
            'columns' => array_values(array_map(static fn (TransferColumn $column): array => [
                'key' => $column->key,
                'label' => $column->label,
            ], $columns)),
        ];
    }

    /**
     * @param array<string, TransferColumn> $columns
     */
    private static function match(string $header, array $columns): string
    {
        $wanted = mb_strtolower(trim($header));
        foreach ($columns as $key => $column) {
            if (mb_strtolower($key) === $wanted || mb_strtolower($column->label) === $wanted) {
                return $key;
            }
        }

        return '';
    }
}

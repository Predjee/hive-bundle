<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer;

/**
 * Turns a value as the product form holds it into a spreadsheet cell and back: choices by their code, several values
 * joined with " | ", yes/no as 1 and 0. Whatever else the form holds is written as it is.
 *
 * @internal
 */
final class CellCodec
{
    public const string SEPARATOR = ' | ';

    private const array YES = ['1', 'yes', 'true', 'ja', 'y', 'j'];

    private const array NO = ['0', 'no', 'false', 'nee', 'n'];

    private function __construct()
    {
    }

    public static function toCell(TransferColumn $column, mixed $value): string
    {
        if ($value === null || $value === '' || $value === []) {
            return '';
        }
        if (\is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (\is_array($value)) {
            return implode(self::SEPARATOR, array_map(static fn (mixed $one): string => self::toCell($column, $one), array_values($value)));
        }

        return \is_scalar($value) ? ($column->shape->choices[(string) $value] ?? (string) $value) : '';
    }

    public static function toForm(TransferColumn $column, string $cell): mixed
    {
        $cell = trim($cell);
        if ($cell === '') {
            return $column->shape->multiple ? [] : null;
        }
        if ($column->shape->multiple) {
            return array_map(static fn (string $one): mixed => self::one($column, trim($one)), array_values(array_filter(explode('|', $cell), static fn (string $one): bool => trim($one) !== '')));
        }

        return self::one($column, $cell);
    }

    private static function one(TransferColumn $column, string $cell): mixed
    {
        if ($column->shape->boolean) {
            return self::yesNo($cell) ?? $cell;
        }
        if ($column->shape->choices !== []) {
            $id = array_search(mb_strtolower($cell), array_map(mb_strtolower(...), $column->shape->choices), true);

            return \is_string($id) ? $id : $cell;
        }

        return $cell;
    }

    public static function bool(string $cell, bool $default): bool
    {
        return self::yesNo($cell) ?? $default;
    }

    private static function yesNo(string $cell): ?bool
    {
        $lower = mb_strtolower(trim($cell));
        if (\in_array($lower, self::YES, true)) {
            return true;
        }

        return \in_array($lower, self::NO, true) ? false : null;
    }

    /**
     * @return list<string>
     */
    public static function list(string $cell): array
    {
        return array_values(array_filter(array_map(trim(...), explode('|', $cell)), static fn (string $one): bool => $one !== ''));
    }
}

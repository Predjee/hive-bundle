<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer;

use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Application\Job\ItemRefused;
use Yiggle\Hive\Catalog\Domain\Model\ProductLevel;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\ProductTypeAttribute;

/**
 * A row's cells as the product form's input, per language: the main language first with the values that are not
 * translated. A value the type cannot hold at this level is refused when it is filled in and skipped when empty, so
 * one file holds products of every type.
 *
 * @internal
 */
final class ImportPayloads
{
    private const string ERROR = 'yiggle_hive.catalog.transfer.error.';

    private function __construct()
    {
    }

    /**
     * @param array<string, string>         $cells
     * @param array<string, TransferColumn> $columns
     * @param array<string, mixed>          $identity the product form's identity fields, sent in every language
     *
     * @return array<string, array<string, mixed>> the product form's input by locale
     *
     * @throws ItemRefused
     */
    public static function of(array $cells, array $columns, ProductType $type, ProductLevel $level, string $mainLocale, array $identity): array
    {
        $links = [];
        foreach ($type->getAttributes() as $link) {
            $links[$link->getAttribute()->getCode()->value] = $link;
        }
        $fields = [
            $mainLocale => [],
        ];
        foreach ($cells as $key => $cell) {
            $column = $columns[$key] ?? null;
            if ($column !== null && self::takes($column, $links, $level, $cell)) {
                $fields[$column->locale ?? $mainLocale][$column->field] = self::value($column, $cell);
            }
        }

        return array_map(static fn (array $form): array => ProductFormData::input($form + $identity), $fields);
    }

    /**
     * @param array<string, ProductTypeAttribute> $links
     *
     * @throws ItemRefused
     */
    private static function takes(TransferColumn $column, array $links, ProductLevel $level, string $cell): bool
    {
        if (self::ownField($column)) {
            return $level !== ProductLevel::Variant;
        }

        return $column->property !== null && self::fits($links[$column->property] ?? null, $level, $column, $cell);
    }

    /**
     * A product's own field per language, such as its search engine title, takes the text; an empty cell empties it.
     */
    private static function value(TransferColumn $column, string $cell): mixed
    {
        if (self::ownField($column)) {
            return trim($cell) === '' ? null : $cell;
        }

        return CellCodec::toForm($column, $cell);
    }

    private static function ownField(TransferColumn $column): bool
    {
        return $column->property === null && $column->field !== '' && ! $column->isItemField();
    }

    /**
     * @throws ItemRefused
     */
    private static function fits(?ProductTypeAttribute $link, ProductLevel $level, TransferColumn $column, string $cell): bool
    {
        if ($link === null || ! $link->getMode()->isSetOn($level)) {
            return $cell === '' ? false : throw new ItemRefused(self::ERROR . ($link === null ? 'not_in_type' : 'not_at_level'), [
                '{column}' => $column->key,
            ]);
        }

        return true;
    }
}

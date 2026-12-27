<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;

/**
 * How a product change reads a loosely typed field from a form, a file or a snapshot.
 *
 * @internal
 */
final class ChangeFields
{
    private function __construct()
    {
    }

    /**
     * Trimmed; empty is null.
     *
     * @param array<array-key, mixed> $fields
     */
    public static function text(array $fields, string $field): ?string
    {
        $value = $fields[$field] ?? null;

        return \is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * `true`, `"1"`, `"yes"` and `"on"` are yes; a field left out is null.
     *
     * @param array<array-key, mixed> $fields
     */
    public static function flag(array $fields, string $field): ?bool
    {
        return \array_key_exists($field, $fields) ? filter_var($fields[$field], \FILTER_VALIDATE_BOOL) : null;
    }

    /**
     * A whole number, or null when empty: a count left empty is not kept.
     *
     * @param array<array-key, mixed> $fields
     *
     * @throws CatalogRuleViolation
     */
    public static function count(array $fields, string $field): ?int
    {
        $value = $fields[$field] ?? null;
        if ($value === null || (\is_string($value) && trim($value) === '')) {
            return null;
        }
        $count = filter_var(\is_string($value) ? trim($value) : $value, \FILTER_VALIDATE_INT);

        return \is_int($count) ? $count : throw CatalogRuleViolation::at($field, 'yiggle_hive.catalog.error.whole_number');
    }

    /**
     * @param array<array-key, mixed> $fields
     *
     * @return array<array-key, mixed>
     */
    public static function map(array $fields, string $field): array
    {
        return \is_array($fields[$field] ?? null) ? $fields[$field] : [];
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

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
     * @param array<array-key, mixed> $fields
     *
     * @return array<array-key, mixed>
     */
    public static function map(array $fields, string $field): array
    {
        return \is_array($fields[$field] ?? null) ? $fields[$field] : [];
    }
}

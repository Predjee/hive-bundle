<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Draft;

/**
 * What an editor changed in a product's form, compared with what is live. Laid over the live form later, everything they did not touch is as it is then.
 *
 * @internal
 */
final readonly class FormChanges
{
    private const string VARIANTS = 'variants';

    /**
     * Of the product itself, or counted by the shop meanwhile.
     */
    private const array NEVER = ['id', 'type', 'productType', 'hasVariants', 'stock'];

    /**
     * @param array<string, mixed>                 $fields   new values of the product
     * @param array<string, array<string, mixed>>  $variants new values by variant id
     * @param list<array<string, mixed>>           $added    new variants
     * @param list<string>                         $removed  variant ids
     * @param list<string>                         $order    variant ids, when their order changed
     */
    private function __construct(
        private array $fields,
        private array $variants,
        private array $added,
        private array $removed,
        private array $order,
    ) {
    }

    /**
     * @param array<string, mixed> $live the form as it is
     * @param array<string, mixed> $form the form as an editor wants it; a missing field was emptied
     */
    public static function between(array $live, array $form): self
    {
        $was = self::rows($live);
        $rows = self::rows($form);
        $ids = array_column($rows, 'id');
        $variants = [];
        foreach ($rows as $row) {
            $id = $row['id'] ?? null;
            $changes = \is_string($id) && isset($was[$id]) ? self::differences($was[$id], $row) : [];
            if ($changes !== []) {
                $variants[(string) $id] = $changes;
            }
        }
        $kept = array_values(array_intersect($ids, array_keys($was)));

        return new self(
            self::differences(array_diff_key($live, [
                self::VARIANTS => true,
            ]), array_diff_key($form, [
                self::VARIANTS => true,
            ])),
            $variants,
            array_values(array_filter($rows, static fn (array $row): bool => ! isset($was[$row['id'] ?? '']))),
            array_values(array_map(strval(...), array_diff(array_keys($was), $kept))),
            $kept === array_values(array_intersect(array_keys($was), $kept)) ? [] : $kept,
        );
    }

    /**
     * @param array<string, mixed> $stored
     */
    public static function fromArray(array $stored): self
    {
        $list = static fn (string $key): array => \is_array($stored[$key] ?? null) ? $stored[$key] : [];

        return new self($list('fields'), $list('variants'), array_values($list('added')), array_values($list('removed')), array_values($list('order')));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter(get_object_vars($this), static fn (array $part): bool => $part !== []);
    }

    public function isEmpty(): bool
    {
        return $this->toArray() === [];
    }

    /**
     * @param array<string, mixed> $live
     *
     * @return array<string, mixed>
     */
    public function on(array $live): array
    {
        $rows = [];
        foreach (array_diff_key(self::rows($live), array_flip($this->removed)) as $id => $row) {
            $rows[$id] = ($this->variants[$id] ?? []) + $row;
        }
        // Variants made after this was saved come last.
        $ordered = array_intersect_key(array_replace(array_flip($this->order), $rows), $rows);

        return $this->fields + [
            self::VARIANTS => [...array_values($ordered), ...$this->added],
        ] + $live;
    }

    /**
     * @param array<string, mixed> $form
     *
     * @return array<array-key, array<string, mixed>> by variant id; a new one by its place
     */
    private static function rows(array $form): array
    {
        $rows = [];
        foreach (\is_array($form[self::VARIANTS] ?? null) ? $form[self::VARIANTS] : [] as $row) {
            if (\is_array($row)) {
                $rows[\is_string($row['id'] ?? null) ? $row['id'] : \count($rows)] = $row;
            }
        }

        return $rows;
    }

    /**
     * @param array<string, mixed> $was
     * @param array<string, mixed> $now
     *
     * @return array<string, mixed>
     */
    private static function differences(array $was, array $now): array
    {
        $changes = [];
        foreach (array_diff(array_unique([...array_keys($was), ...array_keys($now)]), self::NEVER) as $field) {
            if (self::comparable($was[$field] ?? null) !== self::comparable($now[$field] ?? null)) {
                $changes[$field] = $now[$field] ?? null;
            }
        }

        return $changes;
    }

    /**
     * Empty is empty, however a field says so, and a number is the same as text.
     */
    private static function comparable(mixed $value): mixed
    {
        if (\is_array($value)) {
            return self::comparableParts($value);
        }
        if (\is_bool($value)) {
            return $value ? '1' : null;
        }

        return \is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null;
    }

    /**
     * @param array<array-key, mixed> $value
     *
     * @return non-empty-array<array-key, mixed>|null
     */
    private static function comparableParts(array $value): ?array
    {
        $parts = array_filter(array_map(self::comparable(...), $value), static fn (mixed $part): bool => $part !== null);
        if (! array_is_list($value)) {
            ksort($parts);
        }

        return $parts === [] ? null : $parts;
    }
}

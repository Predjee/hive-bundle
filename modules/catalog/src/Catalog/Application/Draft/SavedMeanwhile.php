<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Draft;

use Yiggle\Hive\Shared\Domain\WholeNumber;

/**
 * Two editors, or an editor and the shop, change one product at the same time.
 *
 * @internal
 */
final class SavedMeanwhile
{
    private const string VARIANTS = 'variants';

    private const string STOCK = 'stock';

    /**
     * @param array<string, mixed> $opened the form as it was live when the editor opened it
     * @param array<string, mixed> $form the form as they save it; a missing field was emptied
     * @param array<string, mixed> $live the form as it is live now
     *
     * @return array<string, mixed>
     */
    public static function merge(array $opened, array $form, array $live): array
    {
        $form += [
            self::VARIANTS => $opened[self::VARIANTS] ?? [],
        ];
        $now = self::byId($live);
        // The browser sends it back, so only fields the product has count.
        $was = array_map(static fn (array $row): array => array_intersect_key($row, $now[$row['id']]), array_intersect_key(self::byId($opened), $now));
        // Variants made since, such as all combinations at once, were not there to compare with.
        $was += array_intersect_key($now, self::byId($form));
        // One that somebody else took out since stays out.
        $gone = array_diff_key(self::byId($opened), $now);
        $form[self::VARIANTS] = \is_array($form[self::VARIANTS]) ? array_values(array_filter($form[self::VARIANTS], static fn (mixed $row): bool => ! \is_array($row) || ! \is_string($row['id'] ?? null) || ! isset($gone[$row['id']]))) : $form[self::VARIANTS];
        $opened = [
            self::VARIANTS => array_values($was),
        ] + array_intersect_key($opened, $live);

        $merged = FormChanges::between($opened, $form)->on($live);
        $merged[self::STOCK] = self::stock($opened, $form, $live);
        $given = self::byId($form);
        $merged[self::VARIANTS] = array_map(static fn (mixed $row): mixed => \is_array($row) && isset($was[$row['id'] ?? ''], $given[$row['id']]) ? [
            self::STOCK => self::stock($was[$row['id']], $given[$row['id']], $row),
        ] + $row : $row, \is_array($merged[self::VARIANTS]) ? $merged[self::VARIANTS] : []);

        return $merged;
    }

    /**
     * A new count is as many more or fewer as the editor made it, whatever was sold since.
     *
     * @param array<array-key, mixed> $opened
     * @param array<array-key, mixed> $form
     * @param array<array-key, mixed> $live
     */
    private static function stock(array $opened, array $form, array $live): mixed
    {
        [$was, $given, $now] = [$opened[self::STOCK] ?? null, $form[self::STOCK] ?? null, $live[self::STOCK] ?? null];
        if (trim(\is_scalar($was) ? (string) $was : '') === trim(\is_scalar($given) ? (string) $given : '')) {
            return $now;
        }

        [$before, $counted, $left] = [WholeNumber::of($was), WholeNumber::of($given), WholeNumber::of($now)];

        return $before === null || $counted === null || $left === null ? $given : max(0, $left + $counted - $before);
    }

    /**
     * @param array<string, mixed> $form
     *
     * @return array<string, array<array-key, mixed>>
     */
    private static function byId(array $form): array
    {
        $rows = [];
        foreach (\is_array($form[self::VARIANTS] ?? null) ? $form[self::VARIANTS] : [] as $row) {
            if (\is_array($row) && \is_string($row['id'] ?? null)) {
                $rows[$row['id']] = $row;
            }
        }

        return $rows;
    }
}

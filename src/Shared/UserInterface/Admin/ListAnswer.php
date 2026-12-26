<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Admin;

use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Records in the shape a list view of Sulu reads.
 *
 * @internal
 */
final class ListAnswer
{
    private function __construct()
    {
    }

    /**
     * One page of a longer list.
     *
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed> $more what this list says besides, such as `counts`
     */
    public static function page(string $resourceKey, array $rows, int $total, ListQuery $list, array $more = []): JsonResponse
    {
        return new JsonResponse([
            '_embedded' => [
                $resourceKey => $rows,
            ],
            'total' => $total,
            'page' => $list->page(),
            'pages' => $list->pages($total),
            'limit' => $list->limit(),
            ...$more,
        ]);
    }

    /**
     * A list that is always shown whole.
     *
     * @param list<array<string, mixed>> $rows
     */
    public static function whole(string $resourceKey, array $rows): JsonResponse
    {
        return new JsonResponse([
            '_embedded' => [
                $resourceKey => $rows,
            ],
            'total' => \count($rows),
            'page' => 1,
            'pages' => 1,
            'limit' => max(1, \count($rows)),
        ]);
    }

    /**
     * A short list that is read whole, and searched and paged here.
     *
     * @param list<array<string, mixed>> $rows each with a `label` to search in
     */
    public static function searched(string $resourceKey, array $rows, ListQuery $list): JsonResponse
    {
        $ids = $list->ids();
        if ($ids !== null) {
            $byId = array_column($rows, null, 'id');
            $rows = array_values(array_filter(array_map(static fn (string $id): ?array => $byId[$id] ?? null, $ids)));
        }
        $search = mb_strtolower((string) $list->search());
        if ($search !== '') {
            $rows = array_values(array_filter($rows, static fn (array $row): bool => str_contains(mb_strtolower((string) ($row['label'] ?? '')), $search)));
        }

        return self::page($resourceKey, \array_slice($rows, $list->offset(), $list->limit()), \count($rows), $list);
    }
}

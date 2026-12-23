<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Catalog\Domain\Model\Labels;

/**
 * A short catalogue list for Sulu's list view: searched and paged here, as setup lists stay small.
 *
 * @internal
 */
final class AdminListResponse
{
    private const int DEFAULT_LIMIT = 20;

    private const int MAX_LIMIT = 100;

    private const int MAX_CHOSEN = 500;

    private function __construct()
    {
    }

    /**
     * @param list<array<string, mixed>> $rows each with a `label` to search in
     */
    public static function of(string $resourceKey, array $rows, Request $request): JsonResponse
    {
        $ids = self::ids($request);
        if ($ids !== null) {
            $byId = array_column($rows, null, 'id');
            $rows = array_values(array_filter(array_map(static fn (string $id): ?array => $byId[$id] ?? null, $ids)));
        }
        $search = mb_strtolower(trim($request->query->getString('search')));
        if ($search !== '') {
            $rows = array_values(array_filter($rows, static fn (array $row): bool => str_contains(mb_strtolower((string) ($row['label'] ?? '')), $search)));
        }
        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(self::MAX_LIMIT, max(1, $request->query->getInt('limit', self::DEFAULT_LIMIT)));

        return new JsonResponse([
            '_embedded' => [
                $resourceKey => \array_slice($rows, ($page - 1) * $limit, $limit),
            ],
            'total' => \count($rows),
            'page' => $page,
            'pages' => max(1, (int) ceil(\count($rows) / $limit)),
            'limit' => $limit,
        ]);
    }

    /**
     * The ids a selection field asks for (`?ids=a,b`), in its order, or null for the whole list.
     *
     * @return list<string>|null
     */
    public static function ids(Request $request): ?array
    {
        if (! $request->query->has('ids')) {
            return null;
        }

        $ids = array_values(array_filter(explode(',', $request->query->getString('ids')), static fn (string $id): bool => $id !== ''));

        return \array_slice(array_values(array_unique($ids)), 0, self::MAX_CHOSEN);
    }

    /**
     * The label in the locale, or else the first there is, so a row never shows empty.
     */
    public static function label(Labels $labels, string $locale): string
    {
        return $labels->in($locale) ?? $labels->first();
    }
}

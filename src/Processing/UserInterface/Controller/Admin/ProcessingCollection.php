<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\UserInterface\Controller\Admin;

use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * In the shape of a Sulu list.
 *
 * @internal
 */
final class ProcessingCollection
{
    public const string PATH = '/admin/api/hive/processing';

    /**
     * @param list<array<string, mixed>> $items
     */
    public static function of(string $resourceKey, array $items, ?int $total = null): JsonResponse
    {
        return new JsonResponse([
            '_embedded' => [
                $resourceKey => $items,
            ],
            'total' => $total ?? \count($items),
        ]);
    }
}

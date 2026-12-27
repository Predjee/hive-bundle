<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Symfony;

use Yiggle\Hive\Catalog\Application\Website\CatalogUrlsInterface;

/**
 * Without Sulu's routes, products and categories have no pages.
 *
 * @internal
 */
final readonly class NoCatalogUrls implements CatalogUrlsInterface
{
    #[\Override]
    public function url(string $resourceKey, string $id, string $locale): ?string
    {
        return null;
    }

    #[\Override]
    public function prepare(string $resourceKey, array $ids, string $locale): void
    {
    }
}

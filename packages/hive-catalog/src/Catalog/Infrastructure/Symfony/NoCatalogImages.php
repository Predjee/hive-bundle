<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Symfony;

use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;

/**
 * Without Sulu's media there are no pictures to show.
 *
 * @internal
 */
final readonly class NoCatalogImages implements CatalogImagesInterface
{
    #[\Override]
    public function resolve(array $mediaIds, string $locale): array
    {
        return [];
    }

    #[\Override]
    public function picture(int $mediaId, string $locale): ?string
    {
        return null;
    }

    #[\Override]
    public function thumbnail(int $mediaId, string $locale): ?string
    {
        return null;
    }
}

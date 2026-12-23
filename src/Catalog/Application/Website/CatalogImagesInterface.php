<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

/**
 * @internal
 */
interface CatalogImagesInterface
{
    /**
     * The media as the website's templates read them; a media item that no longer exists is left out.
     *
     * @param list<int> $mediaIds
     *
     * @return list<object>
     */
    public function resolve(array $mediaIds, string $locale): array;

    /**
     * A small square version of the media item for lists, or null when there is none.
     */
    public function thumbnail(int $mediaId, string $locale): ?string;
}

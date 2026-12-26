<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

/**
 * The pictures of products.
 *
 * @api
 *
 * @use-only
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
     * A square version of the media item for a card or a choice on the website, or null when there is none.
     */
    public function picture(int $mediaId, string $locale): ?string;

    /**
     * A tiny square version for a row of the admin's lists, or null when there is none.
     */
    public function thumbnail(int $mediaId, string $locale): ?string;
}

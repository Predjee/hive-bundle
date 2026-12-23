<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Website;

use Sulu\Bundle\MediaBundle\Media\Manager\MediaManagerInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;

/**
 * @internal
 */
final readonly class SuluCatalogImages implements CatalogImagesInterface
{
    public function __construct(
        private MediaManagerInterface $media,
    ) {
    }

    #[\Override]
    public function resolve(array $mediaIds, string $locale): array
    {
        $resolved = [];
        foreach ($mediaIds as $id) {
            try {
                $resolved[] = $this->media->getById($id, $locale);
            } catch (\Throwable) {
                // A deleted image must not take the page down.
                continue;
            }
        }

        return $resolved;
    }
}

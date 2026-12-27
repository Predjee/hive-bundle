<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Website;

use Sulu\Bundle\MediaBundle\Api\Media;
use Sulu\Bundle\MediaBundle\Media\Manager\MediaManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;

/**
 * @internal
 */
final readonly class SuluCatalogImages implements CatalogImagesInterface
{
    private const string THUMBNAIL = 'sulu-50x50';

    public function __construct(
        private MediaManagerInterface $media,
        #[Autowire(param: 'yiggle_hive.catalog.picture_format')]
        private string $format,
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

    #[\Override]
    public function picture(int $mediaId, string $locale): ?string
    {
        return $this->inFormat($this->format, $mediaId, $locale);
    }

    #[\Override]
    public function thumbnail(int $mediaId, string $locale): ?string
    {
        return $this->inFormat(self::THUMBNAIL, $mediaId, $locale);
    }

    private function inFormat(string $format, int $mediaId, string $locale): ?string
    {
        $media = $this->resolve([$mediaId], $locale)[0] ?? null;
        $url = $media instanceof Media ? ($media->getThumbnails()[$format] ?? null) : null;

        return \is_string($url) ? $url : null;
    }
}

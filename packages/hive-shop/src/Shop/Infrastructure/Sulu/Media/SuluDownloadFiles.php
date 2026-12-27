<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Media;

use Sulu\Bundle\MediaBundle\Media\Manager\MediaManagerInterface;
use Sulu\Bundle\MediaBundle\Media\Storage\StorageInterface;
use Yiggle\Hive\Shop\Application\Download\DownloadFile;
use Yiggle\Hive\Shop\Application\Download\DownloadFilesInterface;

/**
 * @internal
 */
final readonly class SuluDownloadFiles implements DownloadFilesInterface
{
    public function __construct(
        private MediaManagerInterface $media,
        private StorageInterface $storage,
    ) {
    }

    #[\Override]
    public function find(int $id, string $locale): ?DownloadFile
    {
        try {
            $version = $this->media->getById($id, $locale)->getFileVersion();
        } catch (\Throwable) {
            // Removed from the library since; the other files are still there.
            return null;
        }

        return new DownloadFile($id, $version->getName(), $version->getMimeType() ?? 'application/octet-stream', (int) $version->getSize(), fn () => $this->storage->load($version->getStorageOptions()));
    }
}

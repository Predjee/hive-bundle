<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Download;

/**
 * Without a media library nothing can be downloaded.
 *
 * @internal
 */
final readonly class NoDownloadFiles implements DownloadFilesInterface
{
    #[\Override]
    public function find(int $id, string $locale): ?DownloadFile
    {
        return null;
    }
}

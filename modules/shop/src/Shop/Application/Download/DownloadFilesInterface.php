<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Download;

/**
 * Where the files that are sold are kept.
 *
 * @internal
 */
interface DownloadFilesInterface
{
    /**
     * Null when it is gone.
     */
    public function find(int $id, string $locale): ?DownloadFile;
}

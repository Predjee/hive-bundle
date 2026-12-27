<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\File;

/**
 * Files the host serves from its `public/` directory, such as brand fonts and logos.
 *
 * @internal
 */
interface PublicFilesInterface
{
    /**
     * Null for a path outside `public/`, a missing file or one larger than the limit.
     */
    public function read(string $publicPath, int $maxBytes): ?string;
}

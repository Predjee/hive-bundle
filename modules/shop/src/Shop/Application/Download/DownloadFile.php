<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Download;

/**
 * @internal
 */
final readonly class DownloadFile
{
    /**
     * @param \Closure(): mixed $open the open stream
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $mimeType,
        public int $bytes,
        public \Closure $open,
    ) {
    }
}

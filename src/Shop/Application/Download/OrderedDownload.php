<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Download;

/**
 * A product of an order with the files that come with it.
 *
 * @internal
 */
final readonly class OrderedDownload
{
    /**
     * @param non-empty-list<DownloadFile> $files
     */
    public function __construct(
        public string $name,
        public array $files,
    ) {
    }
}

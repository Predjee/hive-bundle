<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer\Message;

/**
 * Imports an uploaded file, or with `trial` checks every row and keeps nothing. The handler returns the queued job.
 *
 * @internal
 */
final readonly class StartImportMessage
{
    /**
     * @param list<string> $mapping per column of the file, the catalogue column it fills, or '' to leave it out
     * @param bool         $newChoices whether a name that is no choice of its property yet becomes one
     */
    public function __construct(
        public string $upload,
        public string $format,
        public array $mapping,
        public bool $trial,
        public string $locale,
        public bool $newChoices = false,
    ) {
    }
}

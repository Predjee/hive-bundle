<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Type;

use Yiggle\Hive\Form\Domain\Model\FileKind;

/**
 * @internal What one upload field accepts: the kinds of file, how many and how large, never above the site's limit.
 */
final readonly class UploadLimits
{
    /**
     * @param list<FileKind> $kinds
     */
    private function __construct(
        public array $kinds,
        public int $maxFiles,
        public int $maxBytes,
    ) {
    }

    /**
     * @param array<mixed> $kinds
     */
    public static function of(array $kinds, mixed $maxFiles, mixed $maxSizeMb, int $siteMaxSizeMb): self
    {
        return new self(
            FileKind::listFrom($kinds),
            max(1, (int) $maxFiles),
            min(max(1, (int) $maxSizeMb), $siteMaxSizeMb) * 1024 * 1024,
        );
    }

    public function maxMegabytes(): int
    {
        return (int) ($this->maxBytes / 1024 / 1024);
    }
}

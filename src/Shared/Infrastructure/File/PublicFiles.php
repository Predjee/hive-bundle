<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\File;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\File\PublicFilesInterface;

/**
 * A path comes from configuration or an editor, so it is resolved and must stay inside `public/`.
 *
 * @internal
 */
final readonly class PublicFiles implements PublicFilesInterface
{
    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        private string $projectDir,
    ) {
    }

    #[\Override]
    public function read(string $publicPath, int $maxBytes): ?string
    {
        $root = realpath($this->projectDir . '/public');
        $file = realpath($this->projectDir . '/public/' . ltrim($publicPath, '/'));
        if ($root === false || $file === false || ! str_starts_with($file, $root . \DIRECTORY_SEPARATOR) || ! is_file($file)) {
            return null;
        }
        if (filesize($file) > $maxBytes) {
            return null;
        }
        $bytes = file_get_contents($file);

        return \is_string($bytes) ? $bytes : null;
    }
}

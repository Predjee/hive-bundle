<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Transfer;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Catalog\Application\Transfer\ImportFilesInterface;

/**
 * Files are named by a random token only, outside the web root; a file is forgotten a day after it was uploaded.
 *
 * @internal
 */
final readonly class LocalImportFiles implements ImportFilesInterface
{
    private const int KEPT_SECONDS = 86400;

    public function __construct(
        #[Autowire('%kernel.project_dir%/var/hive_catalog_imports')]
        private string $directory,
        private ClockInterface $clock,
        private Filesystem $filesystem = new Filesystem(),
    ) {
    }

    #[\Override]
    public function keep(string $uploadedPath, string $format): string
    {
        $this->filesystem->mkdir($this->directory);
        $this->forgetOld();
        $token = Uuid::v4()->toRfc4122();
        $this->filesystem->copy($uploadedPath, $this->file($token, $format));

        return $token;
    }

    #[\Override]
    public function path(string $token, string $format): ?string
    {
        if (! Uuid::isValid($token) || preg_match('/^[a-z0-9]+$/', $format) !== 1) {
            return null;
        }
        $path = $this->file($token, $format);

        return is_file($path) ? $path : null;
    }

    #[\Override]
    public function remove(string $token, string $format): void
    {
        $path = $this->path($token, $format);
        if ($path !== null) {
            $this->filesystem->remove($path);
        }
    }

    private function file(string $token, string $format): string
    {
        return $this->directory . '/' . $token . '.' . $format;
    }

    private function forgetOld(): void
    {
        $before = $this->clock->now()->getTimestamp() - self::KEPT_SECONDS;
        foreach (glob($this->directory . '/*') ?: [] as $path) {
            if (filemtime($path) < $before) {
                $this->filesystem->remove($path);
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Template;

/**
 * @internal
 */
final class TwigFiles
{
    /**
     * @return array<string, string> path by name from the directory, sorted; none when it does not exist
     */
    public static function in(string $directory): array
    {
        if (! is_dir($directory)) {
            return [];
        }
        $files = [];
        $entries = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));
        foreach ($entries as $file) {
            if ($file instanceof \SplFileInfo && $file->getExtension() === 'twig') {
                $files[str_replace('\\', '/', substr($file->getPathname(), \strlen($directory) + 1))] = $file->getPathname();
            }
        }
        ksort($files);

        return $files;
    }
}

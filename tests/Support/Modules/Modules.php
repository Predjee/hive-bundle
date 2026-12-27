<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Modules;

/**
 * Where the code of the bundle is: every slice in a module of its own, with the same directories in each. The assets are together, in the root.
 */
final class Modules
{
    public const string ROOT = __DIR__ . '/../../..';

    private function __construct()
    {
    }

    /**
     * @return list<string> their directories
     */
    public static function all(): array
    {
        return array_map(static fn (string $slices): string => \dirname($slices, 2), glob(self::ROOT . '/modules/*/src/Slice') ?: []);
    }

    /**
     * @return non-empty-list<string> every directory with this name, such as `src` or `assets/admin`
     */
    public static function in(string ...$directories): array
    {
        $found = [];
        foreach ($directories as $directory) {
            array_push($found, ...array_filter(array_map(static fn (string $root): string => $root . '/' . $directory, str_starts_with($directory, 'assets') ? [self::ROOT] : self::all()), is_dir(...)));
        }

        return $found === [] ? throw new \LogicException('In no module: ' . implode(', ', $directories)) : $found;
    }

    /**
     * The one module that has it, or the root.
     */
    public static function path(string $file): string
    {
        return array_find(array_map(static fn (string $directory): string => $directory . '/' . $file, [...self::all(), self::ROOT]), static fn (string $path): bool => file_exists($path)) ?? throw new \LogicException('In no module: ' . $file);
    }

    /**
     * @return non-empty-list<string> the texts of every module that has any
     */
    public static function translations(string $domain, string $locale): array
    {
        return array_values(array_filter(array_map(static fn (string $directory): string => $directory . '/' . $domain . '.' . $locale . '.yaml', self::in('translations')), is_file(...))) ?: throw new \LogicException('No texts: ' . $domain . '.' . $locale);
    }

    /**
     * As it is within its module, such as `src/Shop/…`.
     */
    public static function relative(string $path): string
    {
        return (string) preg_replace('~^.*/(?:modules|packages)/[^/]+/~', '', str_replace('\\', '/', $path));
    }
}

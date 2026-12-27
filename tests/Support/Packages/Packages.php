<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Packages;

/**
 * Where the code of the bundle is: every slice in a package of its own, with the same directories in each.
 */
final class Packages
{
    public const string ROOT = __DIR__ . '/../../..';

    private function __construct()
    {
    }

    /**
     * The packages of the bundle itself, not those that connect another system.
     *
     * @return list<string> their directories
     */
    public static function all(): array
    {
        return array_map(static fn (string $slices): string => \dirname($slices, 2), glob(self::ROOT . '/packages/*/src/Slice') ?: []);
    }

    /**
     * @return non-empty-list<string> every directory with this name, such as `src` or `assets/admin`
     */
    public static function in(string ...$directories): array
    {
        $found = [];
        foreach ($directories as $directory) {
            array_push($found, ...array_filter(array_map(static fn (string $package): string => $package . '/' . $directory, self::all()), is_dir(...)));
        }

        return $found === [] ? throw new \LogicException('In no package: ' . implode(', ', $directories)) : $found;
    }

    /**
     * The one package that has it.
     */
    public static function path(string $file): string
    {
        return array_find(array_map(static fn (string $package): string => $package . '/' . $file, self::all()), static fn (string $path): bool => file_exists($path)) ?? throw new \LogicException('In no package: ' . $file);
    }

    /**
     * @return non-empty-list<string> the texts of every package that has any
     */
    public static function translations(string $domain, string $locale): array
    {
        return array_values(array_filter(array_map(static fn (string $directory): string => $directory . '/' . $domain . '.' . $locale . '.yaml', self::in('translations')), is_file(...))) ?: throw new \LogicException('No texts: ' . $domain . '.' . $locale);
    }

    /**
     * As it is within its package, such as `src/Shop/…`.
     */
    public static function relative(string $path): string
    {
        return (string) preg_replace('~^.*/packages/[^/]+/~', '', str_replace('\\', '/', $path));
    }
}

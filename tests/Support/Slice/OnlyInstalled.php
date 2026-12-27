<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Slice;

use Composer\Autoload\ClassLoader;

/**
 * Autoloads as if only some slices were installed: a class of another one does not exist.
 */
final class OnlyInstalled
{
    /**
     * @param list<string> $absent namespaces, such as `Yiggle\\Hive\\Form\\`
     */
    public static function without(array $absent): void
    {
        foreach (spl_autoload_functions() as $loader) {
            if (! \is_array($loader) || ! $loader[0] instanceof ClassLoader) {
                continue;
            }
            spl_autoload_unregister($loader);
            spl_autoload_register(static function (string $class) use ($loader, $absent): void {
                if (! array_any($absent, static fn (string $namespace): bool => str_starts_with($class, $namespace))) {
                    $loader[0]->loadClass($class);
                }
            });
        }
    }

    /**
     * The bundle's classes come from these packages only, as composer would find them.
     *
     * @param list<string> $directories
     */
    public static function in(array $directories): void
    {
        self::without(['Yiggle\\Hive\\Slice\\', 'Yiggle\\Hive\\YiggleHiveBundle', ...array_map(static fn (string $context): string => 'Yiggle\\Hive\\' . basename($context) . '\\', glob(__DIR__ . '/../../../src/*', \GLOB_ONLYDIR) ?: [])]);
        spl_autoload_register(static function (string $class) use ($directories): void {
            $file = str_starts_with($class, 'Yiggle\\Hive\\') ? '/src/' . str_replace('\\', '/', substr($class, 12)) . '.php' : '';
            $directory = $file === '' ? null : array_find($directories, static fn (string $directory): bool => is_file($directory . $file));
            if ($directory !== null) {
                require $directory . $file;
            }
        });
    }
}

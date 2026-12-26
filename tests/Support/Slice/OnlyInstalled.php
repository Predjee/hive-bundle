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
}

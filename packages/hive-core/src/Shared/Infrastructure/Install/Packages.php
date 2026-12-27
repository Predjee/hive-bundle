<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

/**
 * Every slice is a composer package too; `yiggle/hive-bundle` is all of them.
 *
 * @internal
 */
final class Packages
{
    private const string PREFIX = 'yiggle/hive-';

    private function __construct()
    {
    }

    public static function has(string $slice): bool
    {
        return class_exists('Yiggle\\Hive\\Slice\\' . ucfirst($slice) . 'Slice');
    }

    /**
     * @param list<string> $slices
     *
     * @return list<string> names to require
     */
    public static function missing(array $slices): array
    {
        return array_values(array_map(static fn (string $slice): string => self::PREFIX . $slice, array_filter($slices, static fn (string $slice): bool => ! self::has($slice))));
    }
}

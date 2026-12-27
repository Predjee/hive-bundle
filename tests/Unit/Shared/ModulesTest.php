<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Tests\Support\Modules\Modules;

/**
 * The bundle is one package with a module for every slice; only what connects another system is a package of its own.
 */
final class ModulesTest extends TestCase
{
    private const string COPY = '> **This repository is a copy**, made at every change.';

    public function testTheBundleLoadsEveryModule(): void
    {
        $root = self::manifest(Modules::ROOT);
        $modules = array_map(basename(...), Modules::all());

        self::assertSame('symfony-bundle', $root['type']);
        self::assertEqualsCanonicalizing(array_map(static fn (string $module): string => 'modules/' . $module . '/src/', $modules), $root['autoload']['psr-4']['Yiggle\\Hive\\']);
        self::assertSame([], glob(Modules::ROOT . '/modules/*/composer.json'), 'A module is no package.');
    }

    public function testEveryPackageBuildsOnTheBundleAndSaysThatItsRepositoryIsACopy(): void
    {
        $packages = glob(Modules::ROOT . '/packages/*') ?: [];
        self::assertNotSame([], $packages);
        foreach ($packages as $package) {
            $ours = array_filter(array_keys(self::manifest($package)['require']), static fn (string $name): bool => str_starts_with($name, 'yiggle/'));

            self::assertSame(['yiggle/hive-bundle'], array_values($ours), $package);
            self::assertStringContainsString(self::COPY, (string) file_get_contents($package . '/README.md'), $package);
        }
    }

    /**
     * @return array{type: string, autoload: array{'psr-4': array<string, string|list<string>>}, require: array<string, string>}
     */
    private static function manifest(string $directory): array
    {
        /** @var array{type: string, autoload: array{'psr-4': array<string, string|list<string>>}, require: array<string, string>} */
        return json_decode((string) file_get_contents($directory . '/composer.json'), true, flags: \JSON_THROW_ON_ERROR);
    }
}

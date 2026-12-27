<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Tests\Support\Packages\PackageManifests;
use Yiggle\Hive\Tests\Support\Packages\PackageReadme;
use Yiggle\Hive\Tests\Support\Packages\Packages;

/**
 * A site can require the parts it uses and nothing else. That each works without the others is for `SlicesTest`.
 */
final class PackagesTest extends TestCase
{
    public function testAPackageRequiresWhatItsCodeUses(): void
    {
        $outdated = array_keys(array_filter(PackageManifests::in(Packages::ROOT)->files(), static fn (string $contents, string $file): bool => ! is_file($file) || file_get_contents($file) !== $contents, \ARRAY_FILTER_USE_BOTH));

        self::assertSame([], $outdated, 'Run php tools/packages/update.php.');
    }

    public function testEveryPageOfTheDocumentationIsNamedByOnePackage(): void
    {
        $named = array_merge(...array_values(PackageReadme::PAGES));
        $pages = [];
        foreach (new Finder()->files()->in([Packages::ROOT . '/docs/user', Packages::ROOT . '/docs/developer/extending'])->name('*.md') as $file) {
            $pages[] = substr($file->getPathname(), \strlen(Packages::ROOT . '/docs/'), -3);
        }

        self::assertSame([], array_values(array_diff($pages, $named, ['user/README'])), 'Add it to PackageReadme::PAGES.');
        self::assertSame($named, array_values(array_unique($named)));
    }

    public function testEveryRepositoryOfAPackageSaysThatItIsACopy(): void
    {
        foreach (Packages::all() as $package) {
            self::assertStringContainsString(PackageReadme::COPY, (string) file_get_contents($package . '/README.md'), basename($package));
        }
        foreach (glob(Packages::ROOT . '/packages/*/README.md') ?: [] as $readme) {
            self::assertStringContainsString(PackageReadme::COPY, (string) file_get_contents($readme), $readme);
        }
    }

    public function testPickingNeedsNoShop(): void
    {
        $picking = self::requiredBy(Packages::path('src/Picking') . '/../..');

        self::assertSame(['yiggle/hive-core'], array_values(array_filter(array_keys($picking), static fn (string $package): bool => str_starts_with($package, 'yiggle/'))));
        self::assertArrayNotHasKey('symfony/form', $picking);
    }

    public function testTheWholeBundleIsEveryPackage(): void
    {
        $root = json_decode((string) file_get_contents(Packages::ROOT . '/composer.json'), true);
        $names = array_map(static fn (string $package): string => 'yiggle/' . basename($package), Packages::all());

        self::assertSame('metapackage', $root['type'], 'It has no code of its own.');
        self::assertEqualsCanonicalizing($names, array_values(array_filter(array_map(strval(...), array_keys($root['require'])), static fn (string $package): bool => str_starts_with($package, 'yiggle/'))));
        self::assertSame([], array_values(array_diff(array_keys($root['require']), $names, ...array_map(static fn (string $package): array => array_keys(self::requiredBy($package)), Packages::all()))), 'No package requires it.');
    }

    /**
     * @return array<string, string>
     */
    private static function requiredBy(string $package): array
    {
        return json_decode((string) file_get_contents($package . '/composer.json'), true)['require'];
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Yiggle\Hive\Tests\Support\Packages\PackageBuilder;
use Yiggle\Hive\Tests\Support\Packages\PackageManifests;

/**
 * A site can require the parts it uses and nothing else.
 */
final class PackagesTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    private static string $packages;

    #[\Override]
    public static function setUpBeforeClass(): void
    {
        self::$packages = sys_get_temp_dir() . '/hive_bundle/packages_' . getmypid();
        new PackageBuilder(self::ROOT, PackageManifests::in(self::ROOT))->build(self::$packages);
    }

    #[\Override]
    public static function tearDownAfterClass(): void
    {
        new Filesystem()->remove(self::$packages);
    }

    /**
     * @return iterable<string, array{list<string>}>
     */
    public static function installations(): iterable
    {
        foreach (SlicesTest::installations() as $name => [$slices]) {
            yield $name => [$slices];
        }
    }

    /**
     * @param list<string> $slices
     */
    #[DataProvider('installations')]
    public function testASiteRunsOnThePackagesOfWhatItUses(array $slices): void
    {
        exec(implode(' ', array_map(escapeshellarg(...), [\PHP_BINARY, self::ROOT . '/tests/Support/Slice/boot.php', implode(',', $slices), '', 'absent', self::$packages])) . ' 2>&1', $output, $code);

        self::assertSame(0, $code, implode("\n", $output));
        self::assertEqualsCanonicalizing(['core', ...$slices], json_decode((string) end($output), true));
    }

    public function testAPackageRequiresOnlyWhatItUses(): void
    {
        $picking = self::requiredBy('picking');
        self::assertSame('self.version', $picking['yiggle/hive-core'] ?? null);
        self::assertSame([], array_values(array_filter(array_keys($picking), static fn (string $package): bool => str_starts_with($package, 'yiggle/') && $package !== 'yiggle/hive-core')));
        self::assertArrayNotHasKey('symfony/form', $picking);
        self::assertArrayHasKey('yiggle/hive-commerce', self::requiredBy('shop'));
        self::assertArrayHasKey('symfony/form', self::requiredBy('forms'));
    }

    public function testTheWholeBundleStandsInForEveryPackage(): void
    {
        $root = json_decode((string) file_get_contents(self::ROOT . '/composer.json'), true);
        $names = array_map(static fn (string $directory): string => 'yiggle/' . basename($directory), glob(self::$packages . '/*') ?: []);

        self::assertNotSame([], $names);
        self::assertSame([], array_values(array_diff($names, array_keys($root['replace']))), 'Two packages with the same classes could be installed.');
    }

    public function testEveryRequirementOfTheBundleIsInAPackage(): void
    {
        $root = json_decode((string) file_get_contents(self::ROOT . '/composer.json'), true);
        $required = array_merge(...array_map(static fn (string $directory): array => array_keys(self::requiredBy(substr(basename($directory), 5))), glob(self::$packages . '/*') ?: []));

        self::assertSame([], array_values(array_diff(array_keys($root['require']), $required)));
    }

    /**
     * @return array<string, string>
     */
    private static function requiredBy(string $slice): array
    {
        return json_decode((string) file_get_contents(self::$packages . '/hive-' . $slice . '/composer.json'), true)['require'];
    }
}

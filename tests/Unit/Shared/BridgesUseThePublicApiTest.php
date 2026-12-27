<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Tests\Support\Packages\Packages;

/**
 * The example bridges, and the packages that are released on their own: what they cannot reach, no bridge can.
 */
final class BridgesUseThePublicApiTest extends TestCase
{
    public function testTheExampleBridgesUsePublicTypesOnly(): void
    {
        $internal = [];
        $files = 0;
        foreach (new Finder()->files()->in([__DIR__ . '/../../Support/Bridge', ...array_diff(glob(Packages::ROOT . '/packages/*') ?: [], Packages::all())])->name('*.php') as $file) {
            ++$files;
            preg_match_all('/^use (Yiggle\\\\Hive\\\\(?!Tests)[\w\\\\]+)/m', $file->getContents(), $uses);
            foreach ($uses[1] as $class) {
                self::assertTrue(class_exists($class) || interface_exists($class), $class);
                if (! str_contains((string) new \ReflectionClass($class)->getDocComment(), '@api')) {
                    $internal[] = $file->getFilename() . ': ' . $class;
                }
            }
        }

        self::assertGreaterThan(0, $files);
        self::assertSame([], $internal, 'Make the type @api, or give the bundle a port for what the bridge needs.');
    }
}

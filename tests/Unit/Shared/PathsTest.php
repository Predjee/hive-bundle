<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

/**
 * A class that moves to another folder takes its `__DIR__ . '/../..'` along, and what it points at does not.
 */
final class PathsTest extends TestCase
{
    public function testEveryPathFromAFileLeadsSomewhere(): void
    {
        $paths = 0;
        $wrong = [];
        foreach (Finder::create()->files()->in(\dirname(__DIR__, 3) . '/modules')->exclude('node_modules')->name('*.php') as $file) {
            preg_match_all("/__DIR__ \\. '(\\/[^'*?%]+)'/", $file->getContents(), $found);
            foreach ($found[1] as $path) {
                ++$paths;
                foreach (self::spelledOut($path) as $one) {
                    if (! file_exists($file->getPath() . $one)) {
                        $wrong[] = $file->getRelativePathname() . ': ' . $one;
                    }
                }
            }
        }

        self::assertGreaterThan(20, $paths);
        self::assertSame([], $wrong);
    }

    /**
     * @return list<string> `/{a,b}` as `/a` and `/b`
     */
    private static function spelledOut(string $path): array
    {
        return preg_match('/^(.*?)\{([^}]+)\}(.*)$/', $path, $parts) === 1
            ? array_map(static fn (string $one): string => $parts[1] . $one . $parts[3], explode(',', $parts[2]))
            : [$path];
    }
}

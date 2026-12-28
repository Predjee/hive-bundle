<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

/**
 * Before 1.0 a plain "composer require" brings an older release than the pages are about; after it, no page may still ask for a branch.
 */
final class DocInstallTest extends TestCase
{
    public function testAPageInstallsTheVersionItIsAbout(): void
    {
        $root = \dirname(__DIR__, 3);
        $released = preg_match('/^## \[1\.0\.0\]/m', (string) file_get_contents($root . '/CHANGELOG.md')) === 1;
        $found = 0;
        foreach ([$root . '/README.md', ...$this->pages($root)] as $page) {
            preg_match_all('/composer require (\S*yiggle\/[^\s`]+)/', (string) file_get_contents($page), $asked);
            foreach ($asked[1] as $package) {
                ++$found;
                self::assertMatchesRegularExpression($released ? '/^yiggle\/[a-z-]+$/' : '/^"yiggle\/[a-z-]+:\^1\.0@dev"$/', $package, $page);
            }
        }
        self::assertGreaterThan(5, $found);
    }

    /**
     * @return list<string>
     */
    private function pages(string $root): array
    {
        $pages = [];
        foreach (Finder::create()->files()->name('*.md')->in([$root . '/docs/user', $root . '/docs/developer', $root . '/packages'])->exclude(['vendor', 'node_modules']) as $file) {
            $pages[] = $file->getPathname();
        }

        return $pages;
    }
}

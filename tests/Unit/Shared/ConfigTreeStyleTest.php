<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Tests\Support\Modules\Modules;
use Yiggle\Hive\Tests\Support\Style\ConfigTree;

/**
 * The options of a module read as a tree. With `UPDATE_SNAPSHOTS=1` the files are laid out for you.
 */
final class ConfigTreeStyleTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function trees(): iterable
    {
        foreach (Finder::create()->files()->in([Modules::ROOT . '/modules', Modules::ROOT . '/packages'])->exclude('vendor')->name('*.php')->contains('/->\w+Node\(/') as $file) {
            yield $file->getRelativePathname() => [$file->getPathname()];
        }
    }

    #[DataProvider('trees')]
    public function testTheIndentationShowsTheTree(string $path): void
    {
        $code = (string) file_get_contents($path);
        $formatted = ConfigTree::format($code);
        if (getenv('UPDATE_SNAPSHOTS') === '1') {
            file_put_contents($path, $formatted);
            $code = $formatted;
        }

        self::assertSame($formatted, $code, 'Run this test with UPDATE_SNAPSHOTS=1.');
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Tests\Support\Modules\Modules;

/**
 * Sulu shows nothing for an icon it does not have, so nobody notices a wrong name.
 */
final class AdminIconsTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    public function testEveryIconExistsInSulu(): void
    {
        $css = (string) file_get_contents(self::ROOT . '/vendor/sulu/sulu/src/Sulu/Bundle/AdminBundle/Resources/js/components/Icon/sulu-icon.css');
        self::assertGreaterThan(100, preg_match_all('/\.(su-[a-z-]+):/', $css, $known));

        $unknown = [];
        foreach (new Finder()->files()->in(Modules::in('src', 'config', 'assets/admin'))->name(['*.php', '*.js']) as $file) {
            preg_match_all('/[\'"](su-[a-z-]+)[\'"]/', $file->getContents(), $used);
            foreach (array_diff($used[1], $known[1]) as $icon) {
                $unknown[] = $file->getRelativePathname() . ': ' . $icon;
            }
        }

        self::assertSame([], $unknown);
    }
}

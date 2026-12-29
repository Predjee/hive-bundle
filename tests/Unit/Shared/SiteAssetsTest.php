<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Glob;

/**
 * What the bundle tells AssetMapper to leave alone. AssetMapper is not installed here, so the pattern is read from the file.
 */
final class SiteAssetsTest extends TestCase
{
    #[TestWith(['/site/assets/admin/node_modules/ckeditor5/theme.css', true], 'the build of the admin')]
    #[TestWith(['/site/assets/admin/app.js', true], 'the admin itself')]
    #[TestWith(['/site/assets/styles/app.css', false], 'the stylesheet of the site')]
    #[TestWith(['/site/assets/styles/admin/notes.css', false], 'a folder of the site that is called admin too')]
    public function testTheSiteLeavesOutTheBuildOfTheAdmin(string $file, bool $leftOut): void
    {
        $config = (string) file_get_contents(\dirname(__DIR__, 3) . '/modules/core/config/prepend/shared.php');
        self::assertSame(1, preg_match("/'excluded_patterns' => \\['([^']+)'\\]/", $config, $found));

        // As FrameworkBundle makes it for the mapper.
        self::assertSame($leftOut, preg_match(Glob::toRegex($found[1], true, false), $file) === 1);
    }
}

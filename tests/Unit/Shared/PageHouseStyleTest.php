<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Tests\Support\Packages\Packages;

/**
 * A page of the bundle takes the house style, and its buttons and fields only have a look inside the `shell`.
 */
final class PageHouseStyleTest extends TestCase
{
    public function testEveryPageTakesTheHouseStyle(): void
    {
        $pages = 0;
        foreach (new Finder()->files()->in(Packages::in('templates'))->name('*.html.twig') as $file) {
            $source = (string) file_get_contents($file->getPathname());
            self::assertSame(str_ends_with($file->getRelativePathname(), 'shared/pages/_layout.html.twig'), str_contains($source, 'extends hive_page_template()'), $file->getRelativePathname() . ' extends shared/pages/_layout.html.twig, which fits the layout of a site.');
            if (! str_contains($source, "extends '@YiggleHive/shared/pages/_layout.html.twig'")) {
                continue;
            }
            ++$pages;
            $name = $file->getRelativePathname();
            self::assertStringContainsString('data-hive-brand', $source, $name . ' does not take the house style.');
            if (preg_match("/hive_class\('(button_|input|alert_)/", $source) === 1) {
                self::assertStringContainsString("hive_class('shell')", $source, $name . ' has buttons or fields outside the shell.');
            }
        }

        self::assertGreaterThan(4, $pages);
    }
}

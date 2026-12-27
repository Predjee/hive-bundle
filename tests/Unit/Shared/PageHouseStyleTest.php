<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;

/**
 * A page of the bundle takes the house style, and its buttons and fields only have a look inside the `shell`.
 */
final class PageHouseStyleTest extends TestCase
{
    public function testEveryPageTakesTheHouseStyle(): void
    {
        $pages = 0;
        $templates = \dirname(__DIR__, 3) . '/templates';
        foreach (new \RegexIterator(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($templates)), '/\.html\.twig$/') as $file) {
            self::assertInstanceOf(\SplFileInfo::class, $file);
            $source = (string) file_get_contents($file->getPathname());
            if (! str_contains($source, 'extends hive_page_template()')) {
                continue;
            }
            ++$pages;
            $name = substr($file->getPathname(), \strlen($templates) + 1);
            self::assertStringContainsString('data-hive-brand', $source, $name . ' does not take the house style.');
            if (preg_match("/hive_class\('(button_|input|alert_)/", $source) === 1) {
                self::assertStringContainsString("hive_class('shell')", $source, $name . ' has buttons or fields outside the shell.');
            }
        }

        self::assertGreaterThan(4, $pages);
    }
}

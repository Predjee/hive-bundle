<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Tests\Support\Modules\Modules;

/**
 * Nearly every site has `header { … }` and `footer { … }` in its stylesheet, for its own top and bottom. Inside a form
 * or a product page those rules would colour a row of buttons, so what the bundle puts on a page of the site is a `div`
 * with a class.
 */
final class SiteElementsTest extends TestCase
{
    public function testNothingOnThePageOfASiteIsAHeaderOrFooter(): void
    {
        $found = [];
        foreach (new Finder()->files()->in(Modules::in('templates'))->name('*.html.twig')->sortByName() as $template) {
            if (preg_match('/<(header|footer)\b/i', $template->getContents()) === 1) {
                $found[] = str_replace('\\', '/', $template->getRelativePathname());
            }
        }

        self::assertSame([], $found, 'Use a div with hive_class(): the CSS of a site styles its own header and footer.');
    }
}

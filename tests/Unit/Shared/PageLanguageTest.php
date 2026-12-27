<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Tests\Support\Packages\Packages;

/**
 * An address of the bundle without a language in its path answers in the site's default language, also when a page in
 * another language asks for it. So whoever links to one says the language.
 */
final class PageLanguageTest extends TestCase
{
    private const array SHOWS_NO_WORDS_OR_SETS_ITS_OWN = [
        'hive_brand_stylesheet',
        'hive_catalog_search',
        'hive_e_invoice_webhook',
        'hive_fake_payment',
        'hive_form_entry',
        'hive_form_preview',
        'hive_payment_webhook',
        'hive_site_stylesheet',
    ];

    public function testEveryLinkToAPageWithoutALanguageInItsPathSaysTheLanguage(): void
    {
        $routes = array_diff($this->routesWithoutALanguage(), self::SHOWS_NO_WORDS_OR_SETS_ITS_OWN);
        self::assertContains('hive_form', $routes);

        foreach ($this->sources() as $path => $code) {
            preg_match_all("/(?:generate|generateUrl|path)\('(" . implode('|', $routes) . ")', \[(.*?)\]\)/s", $code, $links, \PREG_SET_ORDER);
            foreach ($links as [, $route, $parameters]) {
                self::assertStringContainsString("'_locale' =>", $parameters, $path . ' links to ' . $route);
            }
        }
    }

    /**
     * @return list<string>
     */
    private function routesWithoutALanguage(): array
    {
        $names = [];
        foreach ($this->sources() as $code) {
            preg_match_all("~#\[Route\((?:'(/_hive/[^']*)'|self::PATH[^,]*), name: '([^']+)'~", $code, $routes, \PREG_SET_ORDER);
            foreach ($routes as [, $path, $name]) {
                if (! str_contains($path, '{_locale}')) {
                    $names[] = $name;
                }
            }
        }

        return $names;
    }

    /**
     * @return iterable<string, string>
     */
    private function sources(): iterable
    {
        foreach (new Finder()->files()->in(Packages::in('src'))->name('*.php') as $file) {
            yield $file->getRelativePathname() => $file->getContents();
        }
    }
}

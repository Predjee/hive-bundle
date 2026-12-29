<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

/**
 * What a visitor opens from a mail or a page can have an address of the site, which takes a language in its own: see
 * `docs/developer/extending/addresses.md`.
 */
final class AddressesVisitorsSeeTest extends TestCase
{
    private const array NOBODY_READS = [
        'hive_brand_stylesheet' => 'a stylesheet',
        'hive_site_stylesheet' => 'a stylesheet',
        'hive_door_file' => 'a file of the app',
        'hive_door_worker' => 'a file of the app',
        'hive_form' => 'the frame of a form in a page',
        'hive_form_entry' => 'for an editor',
        'hive_form_preview' => 'for an editor',
        'hive_catalog_search' => 'the search without a language, which has one with it too',
        'hive_fake_payment' => 'only to try things out',
        'Cancelling::ROUTE' => 'passes on at once',
    ];

    public function testEveryPageCanHaveAnAddressOfTheSite(): void
    {
        $fixed = [];
        foreach (Finder::create()->files()->in([\dirname(__DIR__, 3) . '/modules', \dirname(__DIR__, 3) . '/packages'])->exclude(['vendor', 'Admin'])->name('*Controller.php') as $file) {
            preg_match_all('/#\[Route\((?<path>\'[^\']+\'|[\w:]+)[^\]]*?name: (?<name>\'\w+\'|[\w:]+)(?<rest>.*?)\)\]/s', $file->getContents(), $routes, \PREG_SET_ORDER);
            foreach ($routes as $route) {
                $name = $this->written($route['name'], $file->getContents());
                $path = $this->written($route['path'], $file->getContents());
                $isRead = str_contains($route['rest'], "'GET'") && str_starts_with($path, '/_hive/') && ! str_starts_with($path, '/_hive/{_locale}/');
                if ($isRead && ! str_ends_with($name, '_before') && ! \array_key_exists($name, self::NOBODY_READS)) {
                    $fixed[] = $name . ' at ' . $path;
                }
            }
        }

        self::assertSame([], $fixed, 'Start its path with /_hive/{_locale}/, or say here why no visitor reads it.');
    }

    /**
     * A constant of the same class as what it says.
     */
    private function written(string $code, string $class): string
    {
        if (str_starts_with($code, "'")) {
            return trim($code, "'");
        }
        $constant = substr($code, (int) strrpos($code, ':') + 1);

        return preg_match('/const string ' . $constant . ' = \'([^\']+)\'/', $class, $value) === 1 ? $value[1] : $code;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Tests\Support\Packages\Packages;

/**
 * What a developer or administrator can use has to be findable in the guides.
 */
final class DocCoverageTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    private const string REFERENCE = '/docs/developer/reference.md';

    /**
     * What to find in a class of the bundle, and where it has to be named.
     *
     * @return iterable<string, array{string, list<string>, string}>
     */
    public static function names(): iterable
    {
        yield 'console commands' => ["/AsCommand\\(\\s*(?:name: )?'((?:yiggle|debug|make):[^']+)'/", [self::REFERENCE], 'Add the command to the reference.'];
        yield 'Twig functions and filters' => ["/new Twig(?:Function|Filter)\\('(hive_\\w+)'/", [self::REFERENCE, '/docs/developer/extending/templates.md'], 'Add the function to the reference, or to the page on templates.'];
        yield 'messages on the queue' => ['/^final (?:readonly )?class (\\w+)(?: extends \\w+)? implements [^{]*(?:QueuedMessageInterface|AboutSubmissionInterface)/m', [self::REFERENCE], 'Add the message to the reference: a host routes it.'];
        yield 'extension points' => ['/@api\\b(?:(?!\\*\\/).)*\\*\\/\\s*#\\[AutoconfigureTag\\]\\s*interface (\\w+)/s', ['/docs/developer'], 'Name the interface on a page of the developer guide.'];
    }

    /**
     * @param list<string> $places
     */
    #[DataProvider('names')]
    public function testEverythingAHostUsesIsDocumented(string $pattern, array $places, string $advice): void
    {
        $guides = implode("\n", array_map(self::text(...), $places));
        $found = [];
        $missing = [];
        foreach (Finder::create()->files()->in(Packages::in('src'))->name('*.php') as $file) {
            preg_match_all($pattern, $file->getContents(), $matches);
            foreach ($matches[1] as $name) {
                $found[] = $name;
                if (! str_contains($guides, $name)) {
                    $missing[] = $name;
                }
            }
        }

        self::assertNotSame([], $found, 'The pattern finds nothing any more.');
        self::assertSame([], $missing, $advice);
    }

    private static function text(string $place): string
    {
        $path = self::ROOT . $place;
        if (is_file($path)) {
            return (string) file_get_contents($path);
        }

        return implode("\n", array_map(static fn (\SplFileInfo $file): string => (string) file_get_contents($file->getPathname()), iterator_to_array(Finder::create()->files()->in($path)->name('*.md'), false)));
    }
}

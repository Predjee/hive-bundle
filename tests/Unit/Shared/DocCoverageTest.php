<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Yaml\Yaml;
use Yiggle\Hive\Tests\Support\Modules\Modules;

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
        yield 'tables' => ["/Table\\(name: '(hive_\\w+)'/", ['/docs/developer/data-model.md'], 'Add the table to the data model.'];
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
        foreach (Finder::create()->files()->in(Modules::in('src'))->name('*.php') as $file) {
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

    public function testEveryKindOfFieldIsExplainedToEditors(): void
    {
        $names = Yaml::parseFile(Modules::ROOT . '/modules/forms/translations/admin.en.yaml')['yiggle_hive']['form']['field']['type'];
        $guide = self::text('/docs/user/building-forms.md');

        self::assertSame([], array_values(array_filter($names, static fn (string $name): bool => preg_match('/^\|[^|]*(?<![\w])' . preg_quote($name, '/') . '(?![\w])[^|]*\|/m', $guide) !== 1)), 'Add the field to the table under Fields.');
    }

    public function testEveryStimulusControllerIsExplained(): void
    {
        /** @var array{symfony: array{controllers: array<string, mixed>}} $package */
        $package = json_decode(self::text('/assets/package.json'), true, flags: \JSON_THROW_ON_ERROR);
        $guide = self::text('/docs/developer/extending/stimulus.md');

        self::assertSame([], array_values(array_filter(array_keys($package['symfony']['controllers']), static fn (string $name): bool => ! str_contains($guide, '`' . $name . '`'))), 'Add the controller to the table.');
    }

    public function testEveryFrameAHostCanFollowIsNamed(): void
    {
        $guide = self::text('/docs/developer/extending/frontend.md');
        $missing = [];
        foreach (Finder::create()->files()->in(Modules::in('templates'))->name('*.twig') as $file) {
            preg_match_all('/<turbo-frame id="(hive-[a-z-]+?)-?(?:"|\{\{)/', $file->getContents(), $matches);
            foreach ($matches[1] as $name) {
                if (preg_match('/`' . preg_quote($name, '/') . '(?:-\{[a-z ]+\})?`/', $guide) !== 1) {
                    $missing[$name] = $name;
                }
            }
        }

        self::assertSame([], array_values($missing), 'Add the frame to the table.');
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

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

/**
 * A decision that says nothing about its state, or names a test that is gone, tells a reader something that is not true.
 */
final class DecisionsTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    private const string STATUS = '/^## Status\n\n(Accepted|Proposed|Superseded|Deprecated)\b[^\n]*\(\d{4}-\d{2}-\d{2}\)/m';

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function decisions(): iterable
    {
        foreach (Finder::create()->files()->in(self::ROOT . '/docs/adr')->name('/^\d{3}-.*\.md$/')->sortByName() as $file) {
            yield substr($file->getBasename(), 0, 3) => [$file->getBasename(), $file->getContents()];
        }
    }

    #[DataProvider('decisions')]
    public function testItHasAStateAndEverySection(string $file, string $text): void
    {
        self::assertStringStartsWith('# ADR ' . substr($file, 0, 3) . ': ', $text);
        self::assertMatchesRegularExpression(self::STATUS, $text);
        foreach (['Context', 'Decision', 'Consequences', 'Enforcement'] as $section) {
            self::assertStringContainsString("\n## " . $section . "\n", $text);
        }
    }

    #[DataProvider('decisions')]
    public function testWhatKeepsItTrueExists(string $file, string $text): void
    {
        if (self::stateOf($text) === 'Superseded') {
            self::assertMatchesRegularExpression('/Superseded by \[ADR \d{3}\]/', $text);

            return;
        }
        $enforcement = (string) strstr($text, "\n## Enforcement\n");
        preg_match_all('~`(tests/[\w./-]+)`~', $enforcement, $paths);
        preg_match_all('/`(\w+Test)(?:\.php)?`/', $enforcement, $names);
        $gone = array_filter($paths[1], static fn (string $path): bool => ! file_exists(self::ROOT . '/' . $path) && ! file_exists(self::ROOT . '/' . $path . '.php'));
        $unknown = array_diff($names[1], self::tests());

        self::assertSame([], [...array_values($gone), ...array_values($unknown)], $file);
    }

    public function testTheIndexHasThemAllInOrder(): void
    {
        preg_match_all('/^\| \[\d{3}\]\(([^)]+)\) \| (.+?) \| (\w+)/m', (string) file_get_contents(self::ROOT . '/docs/adr/README.md'), $rows, \PREG_SET_ORDER);
        $expected = [];
        foreach (self::decisions() as [$file, $text]) {
            $expected[] = [$file, substr((string) strtok($text, "\n"), \strlen('# ADR 000: ')), self::stateOf($text)];
        }

        self::assertSame($expected, array_map(static fn (array $row): array => \array_slice($row, 1), $rows));
    }

    private static function stateOf(string $text): string
    {
        return preg_match(self::STATUS, $text, $found) === 1 ? $found[1] : '';
    }

    /**
     * @return list<string>
     */
    private static function tests(): array
    {
        static $tests = null;

        return $tests ??= array_values(array_map(static fn (\SplFileInfo $file): string => $file->getBasename('.php'), iterator_to_array(Finder::create()->files()->in(self::ROOT . '/tests')->exclude('Browser')->name('*Test.php'))));
    }
}

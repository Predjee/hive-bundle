<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Tests\Support\Docs\Docs;
use Yiggle\Hive\Tests\Support\Modules\Modules;

/**
 * The rules for diagrams in docs/CONVENTIONS.md. Whether Mermaid can read them is checked in CI by .github/scripts/diagrams.mjs.
 */
final class DocDiagramsTest extends TestCase
{
    private const string KINDS = '/^(?:flowchart (?:TD|LR|BT)|sequenceDiagram|stateDiagram-v2|erDiagram)$/';

    private const int MOST_NODES = 20;

    private const array NOT_OURS = ['AsEventListener', 'DoctrineFlushMiddleware', 'EnableFlushStamp', 'HandledStamp', 'WooCommerce'];

    /**
     * What somebody who comes for the whole picture opens first.
     */
    private const array WITH_DIAGRAMS = ['docs/user/how-it-works.md', 'docs/user/order-flow.md', 'docs/user/shop.md', 'docs/user/installation.md', 'docs/user/operating.md', 'docs/developer/architecture.md', 'docs/developer/flows.md', 'docs/developer/data-model.md', 'docs/developer/extending/README.md'];

    public function testDiagramsFollowTheConventions(): void
    {
        $wrong = [];
        foreach (Docs::pages() as $path => $text) {
            foreach (Docs::diagrams($text) as $diagram) {
                $kind = trim(strtok($diagram, "\n") ?: '');
                foreach (self::problems($kind, $diagram) as $problem) {
                    $wrong[] = \sprintf('%s, %s: %s', $path, $kind, $problem);
                }
            }
        }

        self::assertSame([], $wrong, 'See docs/CONVENTIONS.md.');
    }

    public function testTheMainPagesShowTheWholePicture(): void
    {
        foreach (self::WITH_DIAGRAMS as $path) {
            self::assertNotSame([], Docs::diagrams(Docs::pages()[$path] ?? ''), $path . ' has no diagram.');
        }
    }

    /**
     * A reader searches for the names in a diagram for developers.
     */
    public function testClassesInDiagramsExist(): void
    {
        $classes = array_flip(array_map(static fn (\SplFileInfo $file): string => $file->getBasename('.php'), iterator_to_array(Finder::create()->files()->in(Modules::in('src'))->name('*.php'), false)));
        $missing = [];
        foreach (Docs::pages() as $path => $text) {
            if (! str_starts_with($path, 'docs/developer/')) {
                continue;
            }
            preg_match_all('/(?<![\w:\\\\\/])(?:[A-Z][a-z]+){2,}\b(?!\()/', implode("\n", Docs::diagrams($text)), $names);
            foreach (array_diff(array_unique($names[0]), self::NOT_OURS) as $name) {
                if (! isset($classes[$name])) {
                    $missing[] = $path . ' names ' . $name;
                }
            }
        }

        self::assertSame([], $missing);
    }

    /**
     * @return list<string>
     */
    private static function problems(string $kind, string $diagram): array
    {
        preg_match_all('/(?:^|[\s&>|])(\w+)(?=[\[({]+["\w])/m', $diagram, $nodes);

        return array_keys(array_filter([
            'use flowchart, sequenceDiagram, stateDiagram-v2 or erDiagram' => preg_match(self::KINDS, $kind) !== 1,
            'GitHub shows no themes, clicks or HTML but <br/>' => preg_match('/%%\{|^\s*click |<(?!br\/>|[-=.]|<)[a-z]/m', $diagram) === 1,
            \sprintf('more than %d nodes, split it', self::MOST_NODES) => str_starts_with($kind, 'flowchart') && \count(array_unique($nodes[1])) > self::MOST_NODES,
        ]));
    }
}

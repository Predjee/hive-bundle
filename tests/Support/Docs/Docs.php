<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Docs;

use Symfony\Component\Finder\Finder;

/**
 * The pages people read: the guides, the decisions and the READMEs.
 */
final class Docs
{
    public const string ROOT = __DIR__ . '/../../..';

    /**
     * Local notes that are not in the repository.
     */
    private const array NOT_PUBLISHED = ['tickets'];

    private function __construct()
    {
    }

    /**
     * @return array<string, string> text by path from the root
     */
    public static function pages(): array
    {
        static $pages = null;
        if ($pages === null) {
            $pages = [];
            $guides = Finder::create()->files()->in(self::ROOT . '/docs')->exclude(self::NOT_PUBLISHED)->notName(['codex-*', 'template.md'])->name('*.md')->sortByName();
            foreach ($guides as $page) {
                $pages['docs/' . $page->getRelativePathname()] = $page->getContents();
            }
            foreach (['README.md', 'CONTRIBUTING.md', ...array_map(static fn (string $path): string => substr($path, \strlen(self::ROOT) + 1), glob(self::ROOT . '/packages/*/README.md') ?: [])] as $path) {
                $pages[$path] = (string) file_get_contents(self::ROOT . '/' . $path);
            }
        }

        return $pages;
    }

    /**
     * @return list<string>
     */
    public static function diagrams(string $text): array
    {
        preg_match_all('/^```mermaid\n(.*?)^```/ms', $text, $blocks);

        return $blocks[1];
    }

    public static function withoutCode(string $text): string
    {
        return (string) preg_replace(['/^ *```.*?^ *```/ms', '/`[^`\n]*`/'], '', $text);
    }

    /**
     * As GitHub names them in a link.
     *
     * @return list<string>
     */
    public static function headings(string $text): array
    {
        preg_match_all('/^#{1,6} +(.+?) *$/m', (string) preg_replace('/^ *```.*?^ *```/ms', '', $text), $lines);
        $names = [];
        $seen = [];
        foreach ($lines[1] as $line) {
            $plain = preg_replace(['/\[([^\]]*)\]\([^)]*\)/', '/[`*]/'], ['$1', ''], $line) ?? $line;
            $name = str_replace(' ', '-', preg_replace('/[^\p{L}\p{N}\p{M}_ -]/u', '', mb_strtolower($plain)) ?? $plain);
            $seen[$name] = ($seen[$name] ?? -1) + 1;
            $names[] = $seen[$name] === 0 ? $name : $name . '-' . $seen[$name];
        }

        return $names;
    }
}

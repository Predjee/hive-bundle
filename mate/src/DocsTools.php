<?php

declare(strict_types=1);

namespace Yiggle\Hive\Mate;

use Symfony\AI\Mate\Attribute\MateTool;

/**
 * @internal
 */
final readonly class DocsTools
{
    private const int MOST = 8;

    public function __construct(
        private Docs $docs,
    ) {
    }

    /**
     * @param string $query Words to look for in English, such as "field type" or "pick-up point"
     * @return array{sections: list<array{page: string, heading: string, excerpt: string}>, hint: string}
     */
    #[MateTool('hive-docs-search', 'Search the Hive documentation', 'Search the documentation of the installed version of Yiggle Hive: forms, products, shop, payments, returns, picking, warehouse, CRM, accounts, and how to extend each.')]
    public function search(string $query): array
    {
        $words = array_values(array_unique(array_filter(explode(' ', DocsSection::words($query)), static fn (string $word): bool => $word !== '')));
        $found = [];
        foreach ($this->docs->sections() as $section) {
            $score = $section->score($words);
            if ($score > 0) {
                $found[] = [
                    'score' => $score,
                    'summary' => $section->summary(),
                ];
            }
        }

        usort($found, static fn (array $one, array $other): int => $other['score'] <=> $one['score']);

        return [
            'sections' => array_column(\array_slice($found, 0, self::MOST), 'summary'),
            'hint' => $found === [] ? 'Nothing found. Try one English word, or read developer/README.md or user/README.md with hive-docs-read.' : 'Read a page with hive-docs-read.',
        ];
    }

    /**
     * @param string $page    A page of hive-docs-search, such as "developer/extending/field-types.md"
     * @param string $heading Only the part under this heading; empty for the whole page
     * @return array{page: string, text: string}
     */
    #[MateTool('hive-docs-read', 'Read a page of the Hive documentation', 'Read a page of the documentation of the installed version of Yiggle Hive, or the part under one heading.')]
    public function read(string $page, string $heading = ''): array
    {
        $markdown = $this->docs->pages()[$page] ?? throw new \InvalidArgumentException(\sprintf('There is no page "%s". Find one with hive-docs-search.', $page));

        return [
            'page' => $page,
            'text' => $heading === '' ? $markdown : self::under($heading, $page, $markdown),
        ];
    }

    private static function under(string $heading, string $page, string $markdown): string
    {
        foreach (DocsSection::allOf($page, $markdown) as $section) {
            if (mb_strtolower($section->heading) === mb_strtolower($heading)) {
                return $section->text;
            }
        }

        throw new \InvalidArgumentException(\sprintf('"%s" has no heading "%s". Leave the heading empty for the whole page.', $page, $heading));
    }
}

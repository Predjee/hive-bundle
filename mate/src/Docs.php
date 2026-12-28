<?php

declare(strict_types=1);

namespace Yiggle\Hive\Mate;

use Symfony\Component\Finder\Finder;

/**
 * The documentation of the installed version, as it comes with the package.
 *
 * @internal
 */
final readonly class Docs
{
    public function __construct(
        private string $directory,
    ) {
    }

    /**
     * @return array<string, string> Markdown by page, such as "user/shop.md".
     */
    public function pages(): array
    {
        $pages = [];
        foreach (Finder::create()->files()->in([$this->directory . '/user', $this->directory . '/developer'])->name('*.md')->sortByName() as $file) {
            $page = substr($file->getPathname(), \strlen($this->directory) + 1);
            $pages[str_replace('\\', '/', $page)] = $file->getContents();
        }

        return $pages;
    }

    /**
     * @return list<DocsSection>
     */
    public function sections(): array
    {
        $sections = [];
        foreach ($this->pages() as $page => $markdown) {
            foreach (DocsSection::allOf($page, $markdown) as $section) {
                $sections[] = $section;
            }
        }

        return $sections;
    }
}

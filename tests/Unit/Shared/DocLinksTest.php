<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Tests\Support\Docs\Docs;

/**
 * A link in the documentation leads somewhere: the page, the picture and the heading exist.
 */
final class DocLinksTest extends TestCase
{
    /**
     * Pages that leave the repository, such as the README on Packagist, link to files on GitHub.
     */
    private const string ON_GITHUB = '~^https://github\.com/Predjee/hive-bundle/(?:blob|tree)/main/~';

    private const string PICTURE_ON_GITHUB = '~^https://raw\.githubusercontent\.com/Predjee/hive-bundle/main/~';

    public function testEveryLinkLeadsSomewhere(): void
    {
        $broken = [];
        foreach (Docs::pages() as $path => $text) {
            preg_match_all('/\]\(([^)\s]+)\)/', Docs::withoutCode($text), $links);
            foreach ($links[1] as $link) {
                if (! self::leadsSomewhere($path, $link)) {
                    $broken[] = $path . ' links to ' . $link;
                }
            }
        }

        self::assertSame([], $broken);
    }

    public function testEveryPictureIsUsed(): void
    {
        $all = implode("\n", Docs::pages());
        $unused = array_filter(array_map(basename(...), glob(Docs::ROOT . '/docs/images/*') ?: []), static fn (string $picture): bool => ! str_contains($all, 'images/' . $picture));

        self::assertSame([], array_values($unused));
    }

    private static function leadsSomewhere(string $from, string $link): bool
    {
        $file = preg_replace([self::ON_GITHUB, self::PICTURE_ON_GITHUB], '', $link, count: $here) ?? $link;
        if ($here === 0) {
            if (preg_match('~^[a-z]+:~', $link) === 1) {
                return true;
            }
            $file = str_starts_with($link, '#') ? basename($from) . $link : $link;
            $file = \dirname($from) . '/' . $file;
        }
        $path = strtok($file, '#') ?: $file;
        $heading = str_contains($file, '#') ? substr($file, \strlen($path) + 1) : null;
        $real = realpath(Docs::ROOT . '/' . $path);

        return $real !== false && ($heading === null || ! str_ends_with($path, '.md') || \in_array($heading, Docs::headings((string) file_get_contents($real)), true));
    }
}

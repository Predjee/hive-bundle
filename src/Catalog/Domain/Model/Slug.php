<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * The part of a URL a category takes: `T-shirts & tops` becomes `t-shirts-tops`.
 *
 * @internal
 */
final class Slug
{
    private function __construct()
    {
    }

    public static function of(string $text): string
    {
        $ascii = (string) transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $text);
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $ascii), '-');

        return substr($slug === '' ? 'category' : $slug, 0, Labels::MAX_LENGTH);
    }
}

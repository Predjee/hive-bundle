<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Search;

/**
 * How visitors type the numbers in a text: `04E 115 561 H` is also searched as `04E115561H`.
 *
 * @internal
 */
final class ArticleNumbers
{
    private const string NUMBER = '#^(?=.*\d)[\p{L}\d]+(?:[ ./_-]+[\p{L}\d]+){1,9}$#u';

    private const int LONGEST = 40;

    private function __construct()
    {
    }

    /**
     * @return list<string> the text, then each number in it without its spaces, dots and dashes
     */
    public static function spellings(string $text): array
    {
        $spellings = [$text];
        foreach (preg_split('#[,;|\n]+#', $text) ?: [] as $part) {
            $part = trim($part);
            if (mb_strlen($part) <= self::LONGEST && preg_match(self::NUMBER, $part) === 1) {
                $spellings[] = (string) preg_replace('#[ ./_-]+#', '', $part);
            }
        }

        return $spellings;
    }
}

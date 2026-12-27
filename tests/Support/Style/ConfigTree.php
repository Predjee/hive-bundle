<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Style;

/**
 * Lays out a Symfony configuration tree so its indentation shows what is in what: every node, `children()` and rule one step
 * further, and `end()` below what it closes.
 */
final class ConfigTree
{
    private const string OPENS = '/->(?:\w+(?:Node|Prototype)|children|validate|beforeNormalization)\(/';

    private const string CLOSES = '/->end\(\)/';

    private const string ROOT = '/^( *)\S.*->\w+Node\(/';

    private const int STEP = 4;

    private function __construct()
    {
    }

    public static function format(string $code): string
    {
        $lines = [];
        $depth = null;
        $shift = 0;
        foreach (explode("\n", (string) preg_replace('/(\$\w+)\n +(->\w+Node\()/', '$1$2', $code)) as $line) {
            $text = ltrim($line);
            if ($depth === null) {
                $lines[] = $line;
                if (! str_starts_with($text, '->') && ! str_ends_with($text, ';') && preg_match(self::ROOT, $line, $root) === 1) {
                    $depth = \strlen($root[1]) + self::STEP * self::opened($text);
                }

                continue;
            }
            if (str_starts_with($text, '->')) {
                $indent = str_starts_with($text, '->end()') ? $depth - self::STEP : $depth;
                $shift = $indent - (\strlen($line) - \strlen($text));
                $depth += self::STEP * self::opened($text);
            }
            $lines[] = $text === '' ? '' : str_repeat(' ', max(0, \strlen($line) - \strlen($text) + $shift)) . $text;
            $depth = str_ends_with($text, ');') ? null : $depth;
        }

        return implode("\n", $lines);
    }

    private static function opened(string $line): int
    {
        return (int) preg_match_all(self::OPENS, $line) - (int) preg_match_all(self::CLOSES, $line);
    }
}

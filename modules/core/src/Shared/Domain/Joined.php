<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain;

/**
 * What there is of a few texts, in one line. A size "0" is a text like any other, while PHP's `array_filter()` drops it.
 *
 * @api
 */
final class Joined
{
    private function __construct()
    {
    }

    /**
     * @param array<string|null> $parts
     */
    public static function with(string $separator, array $parts): string
    {
        return implode($separator, array_filter($parts, static fn (?string $part): bool => $part !== null && $part !== ''));
    }
}
